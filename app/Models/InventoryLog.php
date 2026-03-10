<?php
// Lokasi: laravel_backend/app/Models/InventoryLog.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryLog extends Model {
    use HasFactory;
    public    $timestamps  = false;
    protected $fillable    = [
        'product_id','type','quantity_before','quantity_change',
        'quantity_after','reference_type','reference_id','notes','created_by','created_at',
    ];
    protected function casts(): array {
        return ['created_at' => 'datetime'];
    }

    public function product()    { return $this->belongsTo(Product::class); }
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }

    public function scopeIn($q)         { return $q->where('type', 'in'); }
    public function scopeOut($q)        { return $q->where('type', 'out'); }
    public function scopeAdjust($q)     { return $q->where('type', 'adjustment'); }
    public function scopeByProduct($q, int $id) { return $q->where('product_id', $id); }
    public function scopeRecent($q, int $days = 30) {
        return $q->where('created_at', '>=', now()->subDays($days));
    }

    public function getIsInboundAttribute(): bool  { return $this->type === 'in'; }
    public function getIsOutboundAttribute(): bool { return $this->type === 'out'; }
}