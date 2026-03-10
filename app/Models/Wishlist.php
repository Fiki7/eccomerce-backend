<?php
// Lokasi: laravel_backend/app/Models/Wishlist.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wishlist extends Model {
    use HasFactory;
    protected $fillable = ['customer_id','product_id','product_variant_id'];

    public function customer()       { return $this->belongsTo(Customer::class); }
    public function product()        { return $this->belongsTo(Product::class); }
    public function productVariant() { return $this->belongsTo(ProductVariant::class); }

    public function scopeByCustomer($q, int $id) { return $q->where('customer_id', $id); }

    public function getProductAvailableAttribute(): bool {
        if ($this->product_variant_id) {
            return $this->productVariant?->stock > 0 ?? false;
        }
        return $this->product?->stock > 0 ?? false;
    }
}