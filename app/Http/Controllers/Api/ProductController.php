<?php
// app/Http/Controllers/Api/ProductController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\InventoryLog;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct(private AuditLogService $auditLog) {}

    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'supplier'])
            ->when($request->search, fn($q) => $q->search($request->search))
            ->when($request->category_id, fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->low_stock, fn($q) => $q->lowStock());

        return response()->json(['data' => $query->orderBy('created_at','desc')->paginate($request->per_page ?? 15)]);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json(['data' => $product->load(['category', 'supplier'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'description'   => 'nullable|string',
            'sku'           => 'nullable|string|unique:products',
            'price'         => 'required|numeric|min:0',
            'compare_price' => 'nullable|numeric|min:0',
            'cost_price'    => 'nullable|numeric|min:0',
            'stock'         => 'required|integer|min:0',
            'min_stock'     => 'integer|min:0',
            'category_id'   => 'nullable|exists:categories,id',
            'supplier_id'   => 'nullable|exists:suppliers,id',
            'status'        => 'in:active,inactive,out_of_stock,discontinued',
            'is_featured'   => 'boolean',
            'weight'        => 'nullable|integer|min:0',
        ]);

        $validated['slug'] = Str::slug($validated['name']) . '-' . Str::random(6);
        $validated['created_by'] = $request->user()->id;
        $product = Product::create($validated);

        InventoryLog::create([
            'product_id' => $product->id, 'type' => 'in',
            'quantity_before' => 0, 'quantity_change' => $product->stock,
            'quantity_after' => $product->stock, 'notes' => 'Stok awal',
            'created_by' => $request->user()->id,
        ]);

        $this->auditLog->log('create_product', $request->user(), null, $product->toArray(), $request->ip());
        return response()->json(['data' => $product, 'message' => 'Produk berhasil dibuat.'], 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'name'          => 'sometimes|string|max:255',
            'description'   => 'nullable|string',
            'price'         => 'sometimes|numeric|min:0',
            'compare_price' => 'nullable|numeric|min:0',
            'cost_price'    => 'nullable|numeric|min:0',
            'category_id'   => 'nullable|exists:categories,id',
            'supplier_id'   => 'nullable|exists:suppliers,id',
            'status'        => 'sometimes|in:active,inactive,out_of_stock,discontinued',
            'is_featured'   => 'boolean',
        ]);

        $oldValues = $product->toArray();
        $product->update($validated);
        $this->auditLog->log('update_product', $request->user(), $oldValues, $product->toArray(), $request->ip());

        return response()->json(['data' => $product, 'message' => 'Produk berhasil diperbarui.']);
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->auditLog->log('delete_product', $request->user(), $product->toArray(), null, $request->ip());
        $product->delete();
        return response()->json(['message' => 'Produk berhasil dihapus.']);
    }

    public function updateStock(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'type'      => 'required|in:in,out,adjustment',
            'quantity'  => 'required|integer',
            'notes'     => 'nullable|string',
        ]);

        $before = $product->stock;
        $change = $request->type === 'out' ? -abs($request->quantity) : abs($request->quantity);
        $after = $before + $change;

        if ($after < 0) {
            return response()->json(['message' => 'Stok tidak mencukupi.'], 422);
        }

        $product->update(['stock' => $after, 'status' => $after === 0 ? 'out_of_stock' : 'active']);
        InventoryLog::create([
            'product_id' => $product->id, 'type' => $request->type,
            'quantity_before' => $before, 'quantity_change' => $change,
            'quantity_after' => $after, 'notes' => $request->notes,
            'created_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $product, 'message' => 'Stok berhasil diperbarui.']);
    }

    public function stockAlerts(): JsonResponse
    {
        $lowStock = Product::with('category')->lowStock()->get();
        $outOfStock = Product::with('category')->outOfStock()->get();
        return response()->json(['data' => ['low_stock' => $lowStock, 'out_of_stock' => $outOfStock]]);
    }
}
