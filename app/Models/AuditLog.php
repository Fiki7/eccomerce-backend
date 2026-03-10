<?php
// Lokasi: laravel_backend/app/Models/AuditLog.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model {
    use HasFactory;
    public    $timestamps  = false;
    protected $fillable    = [
        'user_id','action','model_type','model_id',
        'old_values','new_values','ip_address','user_agent','created_at',
    ];
    protected function casts(): array {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user() { return $this->belongsTo(User::class); }

    // Ambil model yang di-audit (polymorphic manual)
    public function auditable() {
        if (!$this->model_type || !$this->model_id) return null;
        $class = "App\\Models\\{$this->model_type}";
        return class_exists($class) ? $class::find($this->model_id) : null;
    }

    public function scopeByUser($q, int $userId)  { return $q->where('user_id', $userId); }
    public function scopeByAction($q, string $act) { return $q->where('action', $act); }
    public function scopeByModel($q, string $type) { return $q->where('model_type', $type); }
    public function scopeRecent($q, int $days = 30) {
        return $q->where('created_at', '>=', now()->subDays($days));
    }
}