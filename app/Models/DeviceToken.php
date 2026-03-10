<?php
// Lokasi: laravel_backend/app/Models/DeviceToken.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceToken extends Model {
    use HasFactory;
    protected $fillable = [
        'user_id','customer_id','token','platform','device_name','is_active','last_used_at',
    ];
    protected function casts(): array {
        return [
            'is_active'    => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    public function user()     { return $this->belongsTo(User::class); }
    public function customer() { return $this->belongsTo(Customer::class); }

    public function scopeActive($q)  { return $q->where('is_active', true); }
    public function scopeAndroid($q) { return $q->where('platform', 'android'); }
    public function scopeIos($q)     { return $q->where('platform', 'ios'); }

    public function markUsed(): void {
        $this->update(['last_used_at' => now()]);
    }
}