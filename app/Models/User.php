<?php
// app/Models/User.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\NewAccessToken;
use App\Models\UserPermission;
use App\Models\Order;
use App\Models\AuditLog;
use App\Models\SupportTicket;
use App\Models\DeviceToken;
use App\Models\Transaction;
use App\Models\Role;

/**
 * @method bool update(array $attributes = [], array $options = [])
 * @method static static create(array $attributes = [])
 * @method static static find(int $id)
 * @method static \Illuminate\Database\Eloquent\Builder where(string $column, mixed $operator, mixed $value = null)
 * @method NewAccessToken createToken(string $name, array $abilities = ['*'])
 * @method \Illuminate\Database\Eloquent\Relations\HasMany tokens()
 */
/**
 * @mixin \Illuminate\Database\Eloquent\Builder
 * @mixin \Illuminate\Database\Eloquent\Model
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $avatar
 * @property string $role
 * @property bool $is_active
 * @property \Carbon\Carbon|null $last_login_at
 * @property \Carbon\Carbon|null $email_verified_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @method bool update(array $attributes = [], array $options = [])
 * @method static static create(array $attributes = [])
 * @method static static|null find(int $id)
 * @method static \Illuminate\Database\Eloquent\Builder where(string $column, mixed $value)
 * @method void tokens()
 * @method \Laravel\Sanctum\NewAccessToken createToken(string $name, array $abilities = ['*'])
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'phone', 'avatar', 'password',
        'role', 'is_active', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // Role Helpers
    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }
    public function isAdmin(): bool { return in_array($this->role, ['super_admin', 'admin']); }
    public function isUser(): bool { return $this->role === 'user'; }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) return true;
        return $this->userPermissions()->where('permission', $permission)->exists();
    }

    // Relationships
    public function userPermissions()
    {
        return $this->hasMany(UserPermission::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    public function tickets()
    {
        return $this->hasMany(SupportTicket::class, 'user_id');
    }

    // Scopes
    public function scopeActive($query) { return $query->where('is_active', true); }
    public function scopeByRole($query, string $role) { return $query->where('role', $role); }
    public function scopeSearch($query, string $search) {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%")
              ->orWhere('phone', 'like', "%{$search}%");
        });
    }
    public function deviceTokens()  { return $this->hasMany(DeviceToken::class); }
    public function transactions()  { return $this->hasMany(Transaction::class, 'created_by'); }
    // ✅ Renamed dari role() → roleModel() untuk hindari konflik dengan kolom 'role'
    public function roleModel()       { return $this->belongsTo(Role::class, 'role', 'name'); }
    public function rolePermissions() { return $this->roleModel()?->permissions() ?? collect(); }
}