<?php
// Lokasi: laravel_backend/app/Models/Banner.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Banner extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'title','description','image','link','position',
        'target','start_date','end_date','is_active','sort_order','created_by',
    ];
    protected function casts(): array {
        return [
            'is_active'  => 'boolean',
            'start_date' => 'datetime',
            'end_date'   => 'datetime',
        ];
    }

    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }

    public function scopeActive($q) { return $q->where('is_active', true); }
    public function scopeByPosition($q, string $pos) { return $q->where('position', $pos); }
    public function scopeOrdered($q) { return $q->orderBy('sort_order'); }
    public function scopeVisible($q) {
        return $q->where('is_active', true)
                 ->where(function ($sub) {
                     $sub->whereNull('start_date')->orWhere('start_date', '<=', now());
                 })
                 ->where(function ($sub) {
                     $sub->whereNull('end_date')->orWhere('end_date', '>=', now());
                 });
    }

    public function getIsExpiredAttribute(): bool {
        return $this->end_date && $this->end_date->isPast();
    }
    public function getIsScheduledAttribute(): bool {
        return $this->start_date && $this->start_date->isFuture();
    }
}