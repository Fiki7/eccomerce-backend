<?php
// app/Http/Controllers/Api/FlashSaleController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class FlashSaleController extends Controller
{
    public function __construct(private AuditLogService $auditLog) {}

    // ══════════════════════════════════════════════════════════════════
    // GET /flash-sales — daftar semua flash sale
    // ══════════════════════════════════════════════════════════════════
    public function index(Request $request): JsonResponse
    {
        // Auto-update status expired
        DB::table('flash_sales')
            ->where('status', 'active')
            ->where('end_time', '<', now())
            ->update(['status' => 'ended', 'updated_at' => now()]);

        // Auto-activate scheduled
        DB::table('flash_sales')
            ->where('status', 'scheduled')
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->update(['status' => 'active', 'updated_at' => now()]);

        $query = DB::table('flash_sales')
            ->whereNull('deleted_at')
            ->orderByDesc('start_time');

        if ($request->filled('status')) $query->where('status', $request->status);

        $perPage    = min((int) $request->get('per_page', 15), 100);
        $flashSales = $query->paginate($perPage);

        // Inject items count per flash sale
        $ids   = collect($flashSales->items())->pluck('id');
        $counts = DB::table('flash_sale_items')
            ->whereIn('flash_sale_id', $ids)
            ->selectRaw('flash_sale_id, COUNT(*) as item_count, SUM(sold_qty) as total_sold')
            ->groupBy('flash_sale_id')
            ->pluck(null, 'flash_sale_id');

        $items = collect($flashSales->items())->map(function ($fs) use ($counts) {
            $c = $counts[$fs->id] ?? null;
            $fs->item_count  = $c?->item_count  ?? 0;
            $fs->total_sold  = $c?->total_sold  ?? 0;
            return $fs;
        });

        return response()->json([
            'success' => true,
            'data'    => array_merge($flashSales->toArray(), ['data' => $items->values()]),
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // GET /flash-sales/active — flash sale aktif sekarang (storefront)
    // ══════════════════════════════════════════════════════════════════
    public function active(): JsonResponse
    {
        $flashSale = DB::table('flash_sales')
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->orderByDesc('start_time')
            ->first();

        if (!$flashSale) {
            return response()->json(['success' => true, 'data' => null, 'message' => 'Tidak ada flash sale aktif.']);
        }

        $items = DB::table('flash_sale_items')
            ->join('products', 'flash_sale_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('flash_sale_items.flash_sale_id', $flashSale->id)
            ->where('flash_sale_items.is_active', true)
            ->select(
                'flash_sale_items.*',
                'products.name as product_name',
                'products.images as product_images',
                'products.price as original_price',
                'products.stock as available_stock',
                'categories.name as category_name'
            )
            ->orderBy('flash_sale_items.sort_order')
            ->get()
            ->map(function ($item) {
                $item->discount_amount   = $item->original_price - $item->sale_price;
                $item->discount_percent  = round(($item->discount_amount / $item->original_price) * 100);
                $item->stock_percent     = $item->stock_qty > 0 ? round(($item->sold_qty / $item->stock_qty) * 100) : 100;
                $item->remaining_stock   = max(0, $item->stock_qty - $item->sold_qty);
                return $item;
            });

        return response()->json([
            'success'    => true,
            'data'       => $flashSale,
            'items'      => $items,
            'ends_at'    => $flashSale->end_time,
            'time_left'  => max(0, Carbon::parse($flashSale->end_time)->diffInSeconds(now())),
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // GET /flash-sales/{id}
    // ══════════════════════════════════════════════════════════════════
    public function show(int $id): JsonResponse
    {
        $flashSale = DB::table('flash_sales')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$flashSale) return response()->json(['success' => false, 'message' => 'Flash sale tidak ditemukan.'], 404);

        $items = DB::table('flash_sale_items')
            ->join('products', 'flash_sale_items.product_id', '=', 'products.id')
            ->where('flash_sale_items.flash_sale_id', $id)
            ->select('flash_sale_items.*', 'products.name as product_name', 'products.images', 'products.price as original_price', 'products.stock as available_stock')
            ->orderBy('flash_sale_items.sort_order')
            ->get();

        return response()->json(['success' => true, 'data' => $flashSale, 'items' => $items]);
    }

    // ══════════════════════════════════════════════════════════════════
    // POST /flash-sales — buat flash sale baru
    // ══════════════════════════════════════════════════════════════════
    public function store(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'name'                     => 'required|string|max:100',
            'start_time'               => 'required|date|after:now',
            'end_time'                 => 'required|date|after:start_time',
            'description'              => 'nullable|string',
            'banner_image'             => 'nullable|string',
            'items'                    => 'required|array|min:1',
            'items.*.product_id'       => 'required|exists:products,id',
            'items.*.sale_price'       => 'required|numeric|min:0',
            'items.*.stock_qty'        => 'required|integer|min:1',
            'items.*.max_per_customer' => 'nullable|integer|min:1',
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        return DB::transaction(function () use ($request) {
            $fsId = DB::table('flash_sales')->insertGetId([
                'name'         => $request->name,
                'description'  => $request->description,
                'banner_image' => $request->banner_image,
                'start_time'   => $request->start_time,
                'end_time'     => $request->end_time,
                'status'       => Carbon::parse($request->start_time)->isFuture() ? 'scheduled' : 'active',
                'created_by'   => $request->user()->id,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            foreach ($request->items as $idx => $item) {
                $product   = DB::table('products')->find($item['product_id']);
                DB::table('flash_sale_items')->insert([
                    'flash_sale_id'    => $fsId,
                    'product_id'       => $item['product_id'],
                    'sale_price'       => $item['sale_price'],
                    'original_price'   => $product->price,
                    'discount_percent' => round((($product->price - $item['sale_price']) / $product->price) * 100),
                    'stock_qty'        => $item['stock_qty'],
                    'sold_qty'         => 0,
                    'max_per_customer' => $item['max_per_customer'] ?? 1,
                    'is_active'        => true,
                    'sort_order'       => $idx,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }

            $flashSale = DB::table('flash_sales')->find($fsId);
            $this->auditLog->log('flash_sale.created', $request->user(), null, ['name' => $flashSale->name], $request->ip());

            return response()->json(['success' => true, 'message' => 'Flash sale berhasil dibuat.', 'data' => $flashSale], 201);
        });
    }

    // ══════════════════════════════════════════════════════════════════
    // PUT /flash-sales/{id}
    // ══════════════════════════════════════════════════════════════════
    public function update(Request $request, int $id): JsonResponse
    {
        $flashSale = DB::table('flash_sales')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$flashSale) return response()->json(['success' => false, 'message' => 'Flash sale tidak ditemukan.'], 404);
        if ($flashSale->status === 'ended') return response()->json(['success' => false, 'message' => 'Flash sale yang sudah berakhir tidak bisa diedit.'], 422);

        $v = Validator::make($request->all(), [
            'name'        => 'sometimes|string|max:100',
            'start_time'  => 'sometimes|date',
            'end_time'    => 'sometimes|date|after:start_time',
            'description' => 'nullable|string',
            'banner_image'=> 'nullable|string',
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        $data = array_filter($request->only(['name','description','banner_image','start_time','end_time']), fn($v) => !is_null($v));
        $data['updated_at'] = now();
        DB::table('flash_sales')->where('id', $id)->update($data);

        return response()->json(['success' => true, 'message' => 'Flash sale berhasil diperbarui.', 'data' => DB::table('flash_sales')->find($id)]);
    }

    // ══════════════════════════════════════════════════════════════════
    // PATCH /flash-sales/{id}/items — update item dalam flash sale
    // ══════════════════════════════════════════════════════════════════
    public function updateItems(Request $request, int $id): JsonResponse
    {
        $flashSale = DB::table('flash_sales')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$flashSale) return response()->json(['success' => false, 'message' => 'Flash sale tidak ditemukan.'], 404);

        $v = Validator::make($request->all(), [
            'items'                    => 'required|array',
            'items.*.product_id'       => 'required|exists:products,id',
            'items.*.sale_price'       => 'required|numeric|min:0',
            'items.*.stock_qty'        => 'required|integer|min:1',
            'items.*.max_per_customer' => 'nullable|integer|min:1',
            'items.*.is_active'        => 'nullable|boolean',
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        DB::transaction(function () use ($request, $id) {
            // Soft remove existing items
            DB::table('flash_sale_items')->where('flash_sale_id', $id)->delete();
            foreach ($request->items as $idx => $item) {
                $product = DB::table('products')->find($item['product_id']);
                DB::table('flash_sale_items')->insert([
                    'flash_sale_id'    => $id,
                    'product_id'       => $item['product_id'],
                    'sale_price'       => $item['sale_price'],
                    'original_price'   => $product->price,
                    'discount_percent' => round((($product->price - $item['sale_price']) / $product->price) * 100),
                    'stock_qty'        => $item['stock_qty'],
                    'sold_qty'         => 0,
                    'max_per_customer' => $item['max_per_customer'] ?? 1,
                    'is_active'        => $item['is_active'] ?? true,
                    'sort_order'       => $idx,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Item flash sale berhasil diperbarui.']);
    }

    // ══════════════════════════════════════════════════════════════════
    // PATCH /flash-sales/{id}/end — akhiri flash sale paksa
    // ══════════════════════════════════════════════════════════════════
    public function end(Request $request, int $id): JsonResponse
    {
        $flashSale = DB::table('flash_sales')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$flashSale) return response()->json(['success' => false, 'message' => 'Flash sale tidak ditemukan.'], 404);
        if ($flashSale->status === 'ended') return response()->json(['success' => false, 'message' => 'Flash sale sudah berakhir.'], 422);

        DB::table('flash_sales')->where('id', $id)->update(['status' => 'ended', 'end_time' => now(), 'updated_at' => now()]);
        $this->auditLog->log('flash_sale.ended', $request->user(), ['status' => $flashSale->status], ['status' => 'ended'], $request->ip());

        return response()->json(['success' => true, 'message' => 'Flash sale berhasil diakhiri.']);
    }

    // ══════════════════════════════════════════════════════════════════
    // DELETE /flash-sales/{id}
    // ══════════════════════════════════════════════════════════════════
    public function destroy(Request $request, int $id): JsonResponse
    {
        $flashSale = DB::table('flash_sales')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$flashSale) return response()->json(['success' => false, 'message' => 'Flash sale tidak ditemukan.'], 404);
        if ($flashSale->status === 'active') return response()->json(['success' => false, 'message' => 'Flash sale yang sedang aktif tidak bisa dihapus. Akhiri dulu.'], 422);

        DB::table('flash_sales')->where('id', $id)->update(['deleted_at' => now()]);
        $this->auditLog->log('flash_sale.deleted', $request->user(), ['name' => $flashSale->name], null, $request->ip());

        return response()->json(['success' => true, 'message' => 'Flash sale berhasil dihapus.']);
    }
}