<?php
// app/Services/AuditLogService.php
namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    public function log(
        string $action,
        User $user,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ip = null,
        ?Model $model = null
    ): void {
        AuditLog::create([
            'user_id'    => $user->id,
            'action'     => $action,
            'model_type' => $model ? get_class($model) : null,
            'model_id'   => $model?->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ip,
        ]);
    }
}
