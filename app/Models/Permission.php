<?php
// Lokasi: laravel_backend/app/Models/Permission.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $label
 * @property string $group
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder where(string $column, mixed $value)
 * @method static \Illuminate\Database\Eloquent\Builder byGroup(string $group)
 */
class Permission extends Model
{
    use HasFactory;

    protected $table    = 'permissions';
    protected $fillable = ['name', 'label', 'group'];

    // ── Relasi ke Role via pivot role_permissions (permission_id) ─────────────
    public function roles()
    {
        return $this->belongsToMany(
            Role::class,
            'role_permissions',  // pivot table
            'permission_id',     // FK kolom ini di pivot
            'role_id'            // FK kolom Role di pivot
        )->withTimestamps();
    }

    // ── Relasi ke UserPermission (simpan permission name sebagai string) ───────
    // user_permissions.permission = permissions.name (bukan id)
    public function userPermissions()
    {
        return $this->hasMany(
            UserPermission::class,
            'permission',  // FK di tabel user_permissions
            'name'         // local key di tabel permissions
        );
    }

    // ── Scope ─────────────────────────────────────────────────────────────────
    public function scopeByGroup($query, string $group)
    {
        return $query->where('group', $group);
    }
}