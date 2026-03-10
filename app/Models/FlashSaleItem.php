<?php
// Lokasi: laravel_backend/app/Models/FlashSaleItem.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlashSaleItem extends Model {
    use HasFactory;
    protected $fillable = [
        'flash_sale_id','product_id','sale_price','original_price',
        'discount_percent','stock_qty','sold_qty','max_per_customer','sort_order','is_active',
    ];
    protected function casts(): array {
        return [
            'sale_price'       => 'decimal:2',
            'original_price'   => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'is_active'        => 'boolean',
        ];
    }

    public function flashSale() { return $this->belongsTo(FlashSale::class); }
    public function product()   { return $this->belongsTo(Product::class); }

    public function scopeActive($q)   { return $q->where('is_active', true); }
    public function scopeInStock($q)  { return $q->whereRaw('sold_qty < stock_qty'); }
    public function scopeOrdered($q)  { return $q->orderBy('sort_order'); }

    public function getRemainingStockAttribute(): int {
        return max(0, $this->stock_qty - $this->sold_qty);
    }
    public function getIsSoldOutAttribute(): bool {
        return $this->sold_qty >= $this->stock_qty;
    }
    public function getSoldPercentageAttribute(): float {
        return $this->stock_qty > 0
            ? round(($this->sold_qty / $this->stock_qty) * 100, 1)
            : 0;
    }
}