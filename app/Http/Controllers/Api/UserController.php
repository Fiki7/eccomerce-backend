<?php
// app/Http/Controllers/Api/UserController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function __construct(private AuditLogService $auditLog) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()
            ->when($request->search, fn($q) => $q->search($request->search))
            ->when($request->role, fn($q) => $q->byRole($request->role))
            ->when($request->status === 'active', fn($q) => $q->active())
            ->when($request->status === 'inactive', fn($q) => $q->where('is_active', false));

        $users = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'data' => $users->items(),
            'meta' => [
                'current_page'  => $users->currentPage(),
                'last_page'     => $users->lastPage(),
                'per_page'      => $users->perPage(),
                'total'         => $users->total(),
            ],
        ]);
    }

    public function show(User $user): JsonResponse
    {
        $this->authorize('view', $user);
        return response()->json(['data' => $user->load('permissions')]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|unique:users',
            'password' => ['required', Rules\Password::defaults()],
            'phone'    => 'nullable|string|max:20',
            'role'     => 'required|in:user,admin,super_admin',
            'is_active'=> 'boolean',
        ]);

        // Prevent creating super_admin unless current user is super_admin
        if ($validated['role'] === 'super_admin' && !$request->user()->isSuperAdmin()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk membuat Super Admin.'], 403);
        }

        $user = User::create([...$validated, 'password' => Hash::make($validated['password'])]);
        $this->auditLog->log('create_user', $request->user(), null, $user->toArray(), $request->ip());

        return response()->json(['data' => $user, 'message' => 'Pengguna berhasil dibuat.'], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'name'     => 'sometimes|string|max:255',
            'email'    => "sometimes|string|email|unique:users,email,{$user->id}",
            'phone'    => 'sometimes|nullable|string|max:20',
            'role'     => 'sometimes|in:user,admin,super_admin',
            'is_active'=> 'sometimes|boolean',
        ]);

        if (isset($validated['role']) && $validated['role'] === 'super_admin' && !$request->user()->isSuperAdmin()) {
            return response()->json(['message' => 'Tidak dapat mengubah role menjadi Super Admin.'], 403);
        }

        $oldValues = $user->only(array_keys($validated));
        $user->update($validated);
        $this->auditLog->log('update_user', $request->user(), $oldValues, $user->toArray(), $request->ip());

        return response()->json(['data' => $user, 'message' => 'Pengguna berhasil diperbarui.']);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat menghapus akun sendiri.'], 422);
        }

        $this->auditLog->log('delete_user', $request->user(), $user->toArray(), null, $request->ip());
        $user->delete();

        return response()->json(['message' => 'Pengguna berhasil dihapus.']);
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);
        $request->validate(['ids' => 'required|array', 'ids.*' => 'exists:users,id']);

        User::whereIn('id', $request->ids)
            ->where('id', '!=', $request->user()->id)
            ->delete();

        return response()->json(['message' => count($request->ids) . ' pengguna berhasil dihapus.']);
    }

    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);
        $user->update(['is_active' => !$user->is_active]);
        $this->auditLog->log('toggle_user_status', $request->user(), ['is_active' => !$user->is_active], ['is_active' => $user->is_active], $request->ip());

        return response()->json(['data' => $user, 'message' => $user->is_active ? 'Pengguna diaktifkan.' : 'Pengguna dinonaktifkan.']);
    }

    public function updatePermissions(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);
        $request->validate(['permissions' => 'required|array', 'permissions.*' => 'string']);

        $user->userPermissions()->delete();
        foreach ($request->permissions as $permission) {
            $user->userPermissions()->create(['permission' => $permission]);
        }

        return response()->json(['message' => 'Hak akses berhasil diperbarui.']);
    }
}