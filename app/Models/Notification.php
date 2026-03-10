<?php
// Lokasi: laravel_backend/app/Models/Notification.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model {
    protected $keyType  = 'string';
    public    $incrementing = false;
    protected $fillable = [
        'id','type','notifiable_type','notifiable_id','data','read_at',
    ];
    protected function casts(): array {
        return [
            'data'    => 'array',
            'read_at' => 'datetime',
        ];
    }

    // Polymorphic: bisa milik User atau Customer
    public function notifiable() {
        return $this->morphTo();
    }

    public function scopeUnread($q)  { return $q->whereNull('read_at'); }
    public function scopeRead($q)    { return $q->whereNotNull('read_at'); }
    public function scopeForUser($q, int $userId) {
        return $q->where('notifiable_type', User::class)->where('notifiable_id', $userId);
    }

    public function markAsRead(): void {
        if (!$this->read_at) $this->update(['read_at' => now()]);
    }
    public function getIsReadAttribute(): bool { return !is_null($this->read_at); }
}