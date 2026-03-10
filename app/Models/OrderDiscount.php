<?php
// Lokasi: laravel_backend/app/Models/OrderDiscount.php
namespace App\Models;
use Illuminate\Database\Eloquent\Relations\Pivot;

class OrderDiscount extends Pivot {
    protected $table    = 'order_discounts';
    public    $timestamps = true;
    protected $fillable = ['order_id','discount_id','discount_amount'];
    protected function casts(): array {
        return ['discount_amount' => 'decimal:2'];
    }

    public function order()    { return $this->belongsTo(Order::class); }
    public function discount() { return $this->belongsTo(Discount::class); }
}