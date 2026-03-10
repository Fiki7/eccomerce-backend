<?php
// Lokasi: laravel_backend/app/Models/UserPermission.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $permission  ← simpan nama permission (string), bukan id
 * @method static static create(array $attributes = [])
 */
class UserPermission extends Model
{
    use HasFactory;

    protected $table    = 'user_permissions';
    protected $fillable = ['user_id', 'permission'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi balik ke Permission model via name
    public function permissionModel()
    {
        return $this->belongsTo(Permission::class, 'permission', 'name');
    }
}