<?php
// app/Models/Order.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'order_number','customer_id','user_id','status','payment_status',
        'payment_method','subtotal','discount_amount','shipping_amount',
        'tax_amount','total_amount','shipping_address','notes',
        'tracking_number','shipped_at','delivered_at',
    ];
    protected function casts(): array {
        return [
            'shipping_address' => 'array',
            'subtotal'         => 'decimal:2',
            'discount_amount'  => 'decimal:2',
            'shipping_amount'  => 'decimal:2',
            'tax_amount'       => 'decimal:2',
            'total_amount'     => 'decimal:2',
            'shipped_at'       => 'datetime',
            'delivered_at'     => 'datetime',
        ];
    }
    public function customer()  { return $this->belongsTo(Customer::class); }
    public function items()     { return $this->hasMany(OrderItem::class); }
    public function payments()  { return $this->hasMany(Payment::class); }
    public function shipment()  { return $this->hasOne(Shipment::class); }
    public function discounts() { return $this->belongsToMany(Discount::class, 'order_discounts')->withPivot('discount_amount'); }

    public function statusLogs()   { return $this->hasMany(OrderStatusLog::class); }
    public function transactions() { return $this->hasMany(Transaction::class); }
    public function discountUsages() { return $this->hasMany(DiscountUsage::class); }
    public function scopePending($q)    { return $q->where('status', 'pending'); }
    public function scopeProcessing($q) { return $q->where('status', 'processing'); }
    public function getIsActiveAttribute(): bool { return !in_array($this->status, ['delivered','cancelled','refunded']); }
}