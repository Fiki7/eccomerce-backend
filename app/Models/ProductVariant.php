<?php
// Lokasi: laravel_backend/app/Models/ProductVariant.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model {
    use HasFactory;
    protected $fillable = [
        'product_id','name','attributes','sku','price_adjustment','stock','image','is_active',
    ];
    protected function casts(): array {
        return [
            'attributes'       => 'array',
            'price_adjustment' => 'decimal:2',
            'is_active'        => 'boolean',
        ];
    }

    public function product()   { return $this->belongsTo(Product::class); }
    public function cartItems() { return $this->hasMany(CartItem::class); }
    public function wishlists() { return $this->hasMany(Wishlist::class); }

    public function scopeActive($q) { return $q->where('is_active', true); }
    public function scopeInStock($q) { return $q->where('stock', '>', 0); }

    public function getFinalPriceAttribute(): float {
        return $this->product->price + $this->price_adjustment;
    }
}