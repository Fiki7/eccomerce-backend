<?php
// Lokasi: laravel_backend/app/Models/FlashSale.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FlashSale extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'name','start_time','end_time','status',
        'description','banner_image','created_by',
    ];
    protected function casts(): array {
        return [
            'start_time' => 'datetime',
            'end_time'   => 'datetime',
        ];
    }

    public function items()     { return $this->hasMany(FlashSaleItem::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }

    public function scopeActive($q)    { return $q->where('status', 'active'); }
    public function scopeScheduled($q) { return $q->where('status', 'scheduled'); }
    public function scopeLive($q) {
        return $q->where('status', 'active')
                 ->where('start_time', '<=', now())
                 ->where('end_time', '>=', now());
    }

    public function getIsLiveAttribute(): bool {
        return $this->status === 'active'
            && $this->start_time->isPast()
            && $this->end_time->isFuture();
    }
    public function getTimeRemainingAttribute(): int {
        return max(0, now()->diffInSeconds($this->end_time, false));
    }
    public function getProgressPercentageAttribute(): float {
        $total   = $this->start_time->diffInSeconds($this->end_time);
        $elapsed = $this->start_time->diffInSeconds(now());
        return $total > 0 ? round(min(100, ($elapsed / $total) * 100), 2) : 0;
    }
}