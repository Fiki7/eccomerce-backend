<?php
// Lokasi: laravel_backend/app/Models/OrderStatusLog.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderStatusLog extends Model {
    use HasFactory;
    public    $timestamps  = false;
    protected $fillable    = [
        'order_id','status_from','status_to','notes',
        'tracking_number','courier','changed_by','created_at',
    ];
    protected function casts(): array {
        return ['created_at' => 'datetime'];
    }

    public function order()     { return $this->belongsTo(Order::class); }
    public function changedBy() { return $this->belongsTo(User::class, 'changed_by'); }

    public function scopeByOrder($q, int $id) { return $q->where('order_id', $id); }
    public function scopeLatest($q) { return $q->orderByDesc('created_at'); }
}