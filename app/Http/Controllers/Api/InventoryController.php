<?php
// app/Http/Controllers/Api/InventoryController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InventoryController extends Controller
{
    public function __construct(private AuditLogService $auditLog) {}

    // ══════════════════════════════════════════════════════════════════
    // GET /inventory — daftar stok semua produk + filter
    // ══════════════════════════════════════════════════════════════════
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('products')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('suppliers',  'products.supplier_id', '=', 'suppliers.id')
            ->select(
                'products.id', 'products.name', 'products.sku',
                'products.stock', 'products.min_stock', 'products.price',
                'products.status', 'products.images',
                'categories.name as category_name',
                'suppliers.name as supplier_name',
                'products.updated_at'
            )
            ->whereNull('products.deleted_at')
            ->orderByDesc('products.updated_at');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('products.name', 'like', "%$s%")
                ->orWhere('products.sku', 'like', "%$s%"));
        }

        if ($request->filled('status')) {
            $query->where('products.status', $request->status);
        }

        if ($request->filled('stock_status')) {
            match ($request->stock_status) {
                'low'     => $query->whereRaw('products.stock > 0 AND products.stock <= products.min_stock'),
                'out'     => $query->where('products.stock', 0),
                'healthy' => $query->whereRaw('products.stock > products.min_stock'),
                default   => null,
            };
        }

        if ($request->filled('category_id')) {
            $query->where('products.category_id', $request->category_id);
        }

        $perPage   = min((int) $request->get('per_page', 20), 100);
        $inventory = $query->paginate($perPage);

        // Summary
        $summary = DB::table('products')
            ->whereNull('deleted_at')
            ->selectRaw("
                COUNT(*)                                                         as total_sku,
                SUM(stock)                                                       as total_stock,
                SUM(stock * price)                                               as total_value,
                SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END)                      as out_of_stock,
                SUM(CASE WHEN stock > 0 AND stock <= min_stock THEN 1 ELSE 0 END) as low_stock,
                SUM(CASE WHEN stock > min_stock THEN 1 ELSE 0 END)              as healthy
            ")
            ->first();

        return response()->json([
            'success' => true,
            'data'    => $inventory,
            'summary' => $summary,
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // GET /inventory/{productId}/logs — riwayat pergerakan stok
    // ══════════════════════════════════════════════════════════════════
    public function logs(Request $request, int $productId): JsonResponse
    {
        $product = DB::table('products')->where('id', $productId)->whereNull('deleted_at')->first();
        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Produk tidak ditemukan.'], 404);
        }

        $logs = DB::table('inventory_logs')
            ->leftJoin('users', 'inventory_logs.created_by', '=', 'users.id')
            ->where('inventory_logs.product_id', $productId)
            ->select('inventory_logs.*', 'users.name as created_by_name')
            ->orderByDesc('inventory_logs.created_at')
            ->paginate(30);

        return response()->json([
            'success' => true,
            'product' => $product,
            'data'    => $logs,
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // POST /inventory/adjust — adjustment stok manual
    // ══════════════════════════════════════════════════════════════════
    public function adjust(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'type'       => 'required|in:in,out,adjustment,return',
            'quantity'   => 'required|integer|min:1',
            'notes'      => 'nullable|string|max:500',
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);
        }

        return DB::transaction(function () use ($request) {
            $product = DB::table('products')->where('id', $request->product_id)->lockForUpdate()->first();
            $change  = in_array($request->type, ['out']) ? -$request->quantity : $request->quantity;

            if ($change < 0 && ($product->stock + $change) < 0) {
                return response()->json(['success' => false, 'message' => "Stok tidak cukup. Stok saat ini: {$product->stock}."], 422);
            }

            $newStock = $product->stock + $change;

            DB::table('products')->where('id', $product->id)->update([
                'stock'      => $newStock,
                'status'     => $newStock <= 0 ? 'out_of_stock' : ($product->status === 'out_of_stock' ? 'active' : $product->status),
                'updated_at' => now(),
            ]);

            DB::table('inventory_logs')->insert([
                'product_id'      => $product->id,
                'type'            => $request->type,
                'quantity_before' => $product->stock,
                'quantity_change' => $change,
                'quantity_after'  => $newStock,
                'reference_type'  => 'manual',
                'notes'           => $request->notes ?? "Penyesuaian manual oleh admin",
                'created_by'      => $request->user()->id,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            $this->auditLog->log('inventory.adjust', $request->user(), ['stock' => $product->stock], ['stock' => $newStock], $request->ip());

            return response()->json([
                'success' => true,
                'message' => "Stok berhasil diubah dari {$product->stock} menjadi {$newStock}.",
                'data'    => ['product_id' => $product->id, 'stock_before' => $product->stock, 'stock_after' => $newStock],
            ]);
        });
    }

    // ══════════════════════════════════════════════════════════════════
    // POST /inventory/bulk-adjust — bulk adjustment stok
    // ══════════════════════════════════════════════════════════════════
    public function bulkAdjust(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'items'              => 'required|array|min:1|max:50',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.type'       => 'required|in:in,out,adjustment',
            'notes'              => 'nullable|string|max:500',
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);
        }

        $results = [];
        DB::transaction(function () use ($request, &$results) {
            foreach ($request->items as $item) {
                $product = DB::table('products')->where('id', $item['product_id'])->lockForUpdate()->first();
                $change  = $item['type'] === 'out' ? -$item['quantity'] : $item['quantity'];
                if ($change < 0 && ($product->stock + $change) < 0) {
                    $results[] = ['product_id' => $item['product_id'], 'success' => false, 'message' => "Stok tidak cukup ({$product->stock})"];
                    continue;
                }
                $newStock = $product->stock + $change;
                DB::table('products')->where('id', $product->id)->update(['stock' => $newStock, 'updated_at' => now()]);
                DB::table('inventory_logs')->insert([
                    'product_id' => $product->id, 'type' => $item['type'],
                    'quantity_before' => $product->stock, 'quantity_change' => $change, 'quantity_after' => $newStock,
                    'reference_type' => 'bulk_manual', 'notes' => $request->notes ?? 'Bulk adjustment',
                    'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $results[] = ['product_id' => $item['product_id'], 'success' => true, 'stock_after' => $newStock];
            }
        });

        $success = collect($results)->where('success', true)->count();
        return response()->json([
            'success' => true,
            'message' => "$success dari " . count($request->items) . " produk berhasil diupdate.",
            'results' => $results,
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // GET /inventory/alerts — produk stok rendah / habis
    // ══════════════════════════════════════════════════════════════════
    public function alerts(Request $request): JsonResponse
    {
        $outOfStock = DB::table('products')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('products.stock', 0)
            ->whereIn('products.status', ['active', 'out_of_stock'])
            ->whereNull('products.deleted_at')
            ->select('products.id', 'products.name', 'products.sku', 'products.stock', 'products.min_stock', 'products.price', 'categories.name as category_name')
            ->orderBy('products.name')
            ->get();

        $lowStock = DB::table('products')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereRaw('products.stock > 0 AND products.stock <= products.min_stock')
            ->where('products.status', 'active')
            ->whereNull('products.deleted_at')
            ->select('products.id', 'products.name', 'products.sku', 'products.stock', 'products.min_stock', 'products.price', 'categories.name as category_name')
            ->orderBy('products.stock')
            ->get();

        return response()->json([
            'success'     => true,
            'out_of_stock' => ['count' => $outOfStock->count(), 'items' => $outOfStock],
            'low_stock'    => ['count' => $lowStock->count(), 'items' => $lowStock],
        ]);
    }
}