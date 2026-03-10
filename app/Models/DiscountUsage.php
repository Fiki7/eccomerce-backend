<?php
// Lokasi: laravel_backend/app/Models/DiscountUsage.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiscountUsage extends Model {
    use HasFactory;
    public    $timestamps  = false;
    protected $fillable    = [
        'discount_id','customer_id','order_id','discount_amount','used_at',
    ];
    protected function casts(): array {
        return [
            'discount_amount' => 'decimal:2',
            'used_at'         => 'datetime',
        ];
    }

    public function discount() { return $this->belongsTo(Discount::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function order()    { return $this->belongsTo(Order::class); }

    public function scopeByDiscount($q, int $id) { return $q->where('discount_id', $id); }
    public function scopeByCustomer($q, int $id) { return $q->where('customer_id', $id); }
    public function scopeThisMonth($q) {
        return $q->whereYear('used_at', now()->year)->whereMonth('used_at', now()->month);
    }
}