<?php
// Lokasi: laravel_backend/app/Models/SystemSetting.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemSetting extends Model {
    use HasFactory;
    protected $fillable = ['key', 'value', 'type', 'group', 'label', 'is_public'];
    protected function casts(): array {
        return ['is_public' => 'boolean'];
    }

    public function scopeByGroup($q, string $group) { return $q->where('group', $group); }
    public function scopePublic($q)  { return $q->where('is_public', true); }

    // Static helper: ambil value dengan cast otomatis
    public static function get(string $key, mixed $default = null): mixed {
        $setting = Cache::remember("setting:{$key}", 3600, fn() =>
            static::where('key', $key)->first()
        );
        if (!$setting) return $default;
        return match($setting->type) {
            'boolean' => (bool) $setting->value,
            'integer' => (int) $setting->value,
            'float'   => (float) $setting->value,
            'json'    => json_decode($setting->value, true),
            default   => $setting->value,
        };
    }

    // Static helper: set value + clear cache
    public static function set(string $key, mixed $value): void {
        static::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode($value) : $value]);
        Cache::forget("setting:{$key}");
    }

    public function getTypedValueAttribute(): mixed {
        return static::get($this->key, $this->value);
    }
}