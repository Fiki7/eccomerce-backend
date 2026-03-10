<?php
// Lokasi: laravel_backend/app/Models/CartItem.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartItem extends Model {
    use HasFactory;
    protected $fillable = [
        'cart_id','product_id','product_variant_id','quantity','unit_price',
    ];
    protected function casts(): array {
        return ['unit_price' => 'decimal:2'];
    }

    public function cart()           { return $this->belongsTo(Cart::class); }
    public function product()        { return $this->belongsTo(Product::class); }
    public function productVariant() { return $this->belongsTo(ProductVariant::class); }

    public function getSubtotalAttribute(): float {
        return $this->quantity * $this->unit_price;
    }
    public function getProductNameAttribute(): string {
        return $this->product?->name ?? 'Produk tidak ditemukan';
    }
    public function isStockAvailable(): bool {
        $stock = $this->product_variant_id
            ? $this->productVariant?->stock
            : $this->product?->stock;
        return ($stock ?? 0) >= $this->quantity;
    }
}