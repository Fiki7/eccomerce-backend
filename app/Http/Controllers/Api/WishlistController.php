<?php
// app/Http/Controllers/Api/WishlistController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WishlistController extends Controller
{
    // ══════════════════════════════════════════════════════════════════
    // GET /wishlist — ambil wishlist customer yang login
    // ══════════════════════════════════════════════════════════════════
    public function index(Request $request): JsonResponse
    {
        $customerId = $this->resolveCustomerId($request);
        if (!$customerId) return response()->json(['success' => false, 'message' => 'Customer tidak ditemukan.'], 404);

        $items = DB::table('wishlists')
            ->join('products', 'wishlists.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('wishlists.customer_id', $customerId)
            ->whereNull('products.deleted_at')
            ->select(
                'wishlists.id as wishlist_id',
                'wishlists.created_at as added_at',
                'products.id as product_id',
                'products.name',
                'products.slug',
                'products.price',
                'products.images',
                'products.stock',
                'products.status',
                'products.rating_avg',
                'products.rating_count',
                'categories.name as category_name'
            )
            ->orderByDesc('wishlists.created_at')
            ->get()
            ->map(function ($item) {
                // Check apakah sedang flash sale
                $flashSaleItem = DB::table('flash_sale_items')
                    ->join('flash_sales', 'flash_sale_items.flash_sale_id', '=', 'flash_sales.id')
                    ->where('flash_sale_items.product_id', $item->product_id)
                    ->where('flash_sales.status', 'active')
                    ->where('flash_sale_items.is_active', true)
                    ->select('flash_sale_items.sale_price', 'flash_sales.end_time')
                    ->first();

                $item->flash_sale_price = $flashSaleItem?->sale_price;
                $item->flash_sale_ends  = $flashSaleItem?->end_time;
                $item->effective_price  = $flashSaleItem?->sale_price ?? $item->price;
                $item->in_stock         = $item->stock > 0 && $item->status === 'active';
                return $item;
            });

        return response()->json([
            'success' => true,
            'data'    => $items,
            'total'   => $items->count(),
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // POST /wishlist — tambah produk ke wishlist
    // ══════════════════════════════════════════════════════════════════
    public function store(Request $request): JsonResponse
    {
        $customerId = $this->resolveCustomerId($request);
        if (!$customerId) return response()->json(['success' => false, 'message' => 'Customer tidak ditemukan.'], 404);

        $v = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        // Cek sudah ada
        $exists = DB::table('wishlists')
            ->where('customer_id', $customerId)
            ->where('product_id', $request->product_id)
            ->exists();

        if ($exists) {
            return response()->json(['success' => false, 'message' => 'Produk sudah ada di wishlist.', 'already_exists' => true], 409);
        }

        DB::table('wishlists')->insert([
            'customer_id' => $customerId,
            'product_id'  => $request->product_id,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $product = DB::table('products')->find($request->product_id);

        return response()->json([
            'success' => true,
            'message' => "'{$product->name}' berhasil ditambahkan ke wishlist.",
            'data'    => ['product_id' => $request->product_id, 'product_name' => $product->name],
        ], 201);
    }

    // ══════════════════════════════════════════════════════════════════
    // DELETE /wishlist/{productId} — hapus dari wishlist
    // ══════════════════════════════════════════════════════════════════
    public function destroy(Request $request, int $productId): JsonResponse
    {
        $customerId = $this->resolveCustomerId($request);
        if (!$customerId) return response()->json(['success' => false, 'message' => 'Customer tidak ditemukan.'], 404);

        $deleted = DB::table('wishlists')
            ->where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->delete();

        if (!$deleted) return response()->json(['success' => false, 'message' => 'Produk tidak ditemukan di wishlist.'], 404);

        return response()->json(['success' => true, 'message' => 'Produk berhasil dihapus dari wishlist.']);
    }

    // ══════════════════════════════════════════════════════════════════
    // DELETE /wishlist — kosongkan semua wishlist
    // ══════════════════════════════════════════════════════════════════
    public function clear(Request $request): JsonResponse
    {
        $customerId = $this->resolveCustomerId($request);
        if (!$customerId) return response()->json(['success' => false, 'message' => 'Customer tidak ditemukan.'], 404);

        $count = DB::table('wishlists')->where('customer_id', $customerId)->delete();
        return response()->json(['success' => true, 'message' => "$count produk berhasil dihapus dari wishlist."]);
    }

    // ══════════════════════════════════════════════════════════════════
    // POST /wishlist/move-to-cart — pindahkan ke keranjang
    // ══════════════════════════════════════════════════════════════════
    public function moveToCart(Request $request): JsonResponse
    {
        $customerId = $this->resolveCustomerId($request);
        if (!$customerId) return response()->json(['success' => false, 'message' => 'Customer tidak ditemukan.'], 404);

        $v = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'nullable|integer|min:1',
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        $product = DB::table('products')->find($request->product_id);
        if (!$product || $product->stock <= 0) {
            return response()->json(['success' => false, 'message' => 'Produk tidak tersedia atau stok habis.'], 422);
        }

        $qty = $request->get('quantity', 1);

        // Cek atau update cart
        $cartItem = DB::table('cart_items')
            ->join('carts', 'cart_items.cart_id', '=', 'carts.id')
            ->where('carts.customer_id', $customerId)
            ->where('cart_items.product_id', $request->product_id)
            ->select('cart_items.id as cart_item_id', 'cart_items.quantity', 'carts.id as cart_id')
            ->first();

        if ($cartItem) {
            DB::table('cart_items')->where('id', $cartItem->cart_item_id)->update([
                'quantity'   => $cartItem->quantity + $qty,
                'updated_at' => now(),
            ]);
        } else {
            // Pastikan cart ada
            $cart = DB::table('carts')->where('customer_id', $customerId)->first();
            if (!$cart) {
                $cartId = DB::table('carts')->insertGetId([
                    'customer_id' => $customerId,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            } else {
                $cartId = $cart->id;
            }

            DB::table('cart_items')->insert([
                'cart_id'    => $cartId,
                'product_id' => $request->product_id,
                'quantity'   => $qty,
                'price'      => $product->price,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Hapus dari wishlist
        DB::table('wishlists')
            ->where('customer_id', $customerId)
            ->where('product_id', $request->product_id)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => "'{$product->name}' berhasil dipindahkan ke keranjang.",
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // GET /wishlist/check/{productId} — cek apakah produk di wishlist
    // ══════════════════════════════════════════════════════════════════
    public function check(Request $request, int $productId): JsonResponse
    {
        $customerId = $this->resolveCustomerId($request);
        if (!$customerId) return response()->json(['in_wishlist' => false]);

        $inWishlist = DB::table('wishlists')
            ->where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->exists();

        return response()->json(['success' => true, 'in_wishlist' => $inWishlist, 'product_id' => $productId]);
    }

    // ══════════════════════════════════════════════════════════════════
    // Helper — resolve customer_id dari auth user
    // ══════════════════════════════════════════════════════════════════
    private function resolveCustomerId(Request $request): ?int
    {
        $user = $request->user();
        // Jika ada customer_id di request (guest token), pakai itu
        if ($request->filled('customer_id')) return (int) $request->customer_id;
        // Cari customer by user_id
        $customer = DB::table('customers')->where('user_id', $user->id)->first();
        return $customer?->id;
    }
}