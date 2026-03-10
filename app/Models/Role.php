<?php
// Lokasi: laravel_backend/app/Models/Role.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model {
    use HasFactory;
    protected $fillable = ['name', 'label', 'description', 'is_system'];
    protected function casts(): array {
        return ['is_system' => 'boolean'];
    }

    public function permissions() {
        return $this->belongsToMany(Permission::class, 'role_permissions')
                    ->withTimestamps();
    }
    public function users() {
        return $this->hasMany(User::class, 'role', 'name');
    }

    public function scopeSystem($q)    { return $q->where('is_system', true); }
    public function scopeCustom($q)    { return $q->where('is_system', false); }
    public function hasPermission(string $perm): bool {
        return $this->permissions()->where('name', $perm)->exists();
    }
}