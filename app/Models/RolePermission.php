<?php
// Lokasi: laravel_backend/app/Models/RolePermission.php
namespace App\Models;
use Illuminate\Database\Eloquent\Relations\Pivot;

class RolePermission extends Pivot {
    protected $fillable = ['role_id', 'permission_id'];
    protected $table    = 'role_permissions';
    public    $timestamps = true;

    public function role()       { return $this->belongsTo(Role::class); }
    public function permission() { return $this->belongsTo(Permission::class); }
}