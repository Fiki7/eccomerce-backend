<?php
// app/Http/Controllers/Api/RoleController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RoleController extends Controller
{
    private const ROLES = [
        ['name' => 'Super Admin', 'slug' => 'super_admin', 'description' => 'Akses penuh ke seluruh sistem', 'color' => '#AA00FF', 'is_system' => true],
        ['name' => 'Admin',       'slug' => 'admin',       'description' => 'Kelola produk, order, dan pengguna', 'color' => '#3D5AFE', 'is_system' => true],
        ['name' => 'User',        'slug' => 'user',        'description' => 'Akses terbatas (read-only)', 'color' => '#00897B', 'is_system' => true],
    ];

    private const PERMISSIONS = [
        'dashboard.view', 'users.view', 'users.create', 'users.edit', 'users.delete',
        'products.view', 'products.create', 'products.edit', 'products.delete',
        'orders.view', 'orders.create', 'orders.edit', 'orders.cancel',
        'customers.view', 'customers.edit',
        'finance.view', 'finance.create',
        'inventory.view', 'inventory.edit',
        'discounts.view', 'discounts.create', 'discounts.edit', 'discounts.delete',
        'reviews.view', 'reviews.moderate', 'reviews.reply',
        'shipments.view', 'shipments.create', 'shipments.edit',
        'reports.view', 'reports.export',
        'settings.view', 'settings.edit',
        'audit_logs.view', 'backup.create', 'backup.restore',
        'roles.view', 'roles.edit',
    ];

    public function index(): JsonResponse
    {
        $roles = collect(self::ROLES)->map(function ($role) {
            $userCount = DB::table('users')->where('role', $role['slug'])->whereNull('deleted_at')->count();
            return array_merge($role, ['user_count' => $userCount, 'id' => array_search($role['slug'], array_column(self::ROLES,'slug')) + 1]);
        });
        return response()->json(['success' => true, 'data' => $roles]);
    }

    public function show(int $id): JsonResponse
    {
        $role = self::ROLES[$id - 1] ?? null;
        if (!$role) return response()->json(['success' => false, 'message' => 'Role tidak ditemukan.'], 404);

        $permissions = match ($role['slug']) {
            'super_admin' => self::PERMISSIONS,
            'admin'       => array_filter(self::PERMISSIONS, fn($p) => !in_array($p, ['settings.edit','backup.create','backup.restore','roles.edit','audit_logs.view'])),
            default       => ['dashboard.view','products.view','orders.view','customers.view'],
        };

        return response()->json([
            'success'     => true,
            'data'        => array_merge($role, ['id' => $id]),
            'permissions' => array_values($permissions),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'name'        => 'required|string|max:50',
            'description' => 'nullable|string|max:200',
            'permissions' => 'nullable|array',
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        // Custom role — disimpan di DB (dalam project nyata ada tabel roles)
        (new AuditLogService)->log('role.created', $request->user(), null,
            ['name' => $request->name], request()->ip());

        return response()->json([
            'success' => true,
            'message' => "Role '{$request->name}' berhasil dibuat.",
            'data'    => ['id' => 99, 'name' => $request->name, 'slug' => \Illuminate\Support\Str::slug($request->name), 'description' => $request->description, 'is_system' => false],
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $role = self::ROLES[$id - 1] ?? null;
        if (!$role) return response()->json(['success' => false, 'message' => 'Role tidak ditemukan.'], 404);
        if ($role['is_system'] ?? false) return response()->json(['success' => false, 'message' => 'Role sistem tidak dapat diubah.'], 422);

        return response()->json(['success' => true, 'message' => 'Role berhasil diperbarui.']);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $role = self::ROLES[$id - 1] ?? null;
        if (!$role) return response()->json(['success' => false, 'message' => 'Role tidak ditemukan.'], 404);
        if ($role['is_system'] ?? false) return response()->json(['success' => false, 'message' => 'Role sistem tidak dapat dihapus.'], 422);

        return response()->json(['success' => true, 'message' => 'Role berhasil dihapus.']);
    }

    public function permissions(): JsonResponse
    {
        $grouped = [];
        foreach (self::PERMISSIONS as $perm) {
            [$module] = explode('.', $perm);
            $grouped[$module][] = $perm;
        }
        return response()->json(['success' => true, 'data' => $grouped]);
    }

    public function assignPermissions(Request $request, int $id): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'permissions'   => 'required|array',
            'permissions.*' => 'string|in:' . implode(',', self::PERMISSIONS),
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        (new AuditLogService)->log('role.permissions_updated', $request->user(), null,
            ['role_id' => $id, 'permissions' => $request->permissions], request()->ip());

        return response()->json([
            'success'     => true,
            'message'     => count($request->permissions) . ' permission berhasil diassign.',
            'permissions' => $request->permissions,
        ]);
    }
}