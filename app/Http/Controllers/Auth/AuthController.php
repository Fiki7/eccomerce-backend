<?php
// Lokasi: laravel_backend/app/Http/Controllers/Auth/AuthController.php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules;

class AuthController extends Controller
{
    public function __construct(private AuditLogService $auditLog) {}

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        if (!Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            return response()->json(['message' => 'Akun Anda telah dinonaktifkan. Hubungi administrator.'], 403);
        }

        $user->update(['last_login_at' => now()]);
        $token = $user->createToken('auth_token')->plainTextToken;

        // ✅ Fix: ip sebagai string, bukan array
        $this->auditLog->log('login', $user, null, null, $request->ip());

        return response()->json([
            'data' => [
                'token'      => $token,
                'token_type' => 'Bearer',
                'expires_in' => config('sanctum.expiration', 43200),
                'user'       => $this->formatUser($user),
            ],
            'message' => 'Login berhasil.',
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'phone'    => 'nullable|string|max:20',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'phone'    => $request->phone,
            'role'     => 'user',
            'is_active'=> true,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        // ✅ Fix: ip sebagai string
        $this->auditLog->log('register', $user, null, null, $request->ip());

        return response()->json([
            'data'    => [
                'token'      => $token,
                'token_type' => 'Bearer',
                'expires_in' => 43200,
                'user'       => $this->formatUser($user),
            ],
            'message' => 'Registrasi berhasil.',
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auditLog->log('logout', $request->user(), null, null, $request->ip());
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function profile(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->formatUser($request->user())]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $request->validate([
            'name'  => 'sometimes|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
        ]);

        $oldValues = $user->only(['name', 'phone']);
        $user->update($request->only(['name', 'phone']));

        $this->auditLog->log('update_profile', $user, $oldValues, $user->only(['name', 'phone']), $request->ip());

        return response()->json([
            'data'    => $this->formatUser($user),
            'message' => 'Profil berhasil diperbarui.',
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required',
            'password'         => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Password saat ini tidak sesuai.'], 422);
        }

        $user->update(['password' => Hash::make($request->password)]);
        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        $this->auditLog->log('change_password', $user, null, null, $request->ip());

        return response()->json([
            'data'    => ['token' => $token],
            'message' => 'Password berhasil diubah.',
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);
        $status = Password::sendResetLink($request->only('email'));
        return response()->json(['message' => __($status)]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            fn ($user) => $user->forceFill(['password' => Hash::make($request->password)])->save()
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => 'Password berhasil direset.'])
            : response()->json(['message' => __($status)], 400);
    }

    private function formatUser(User $user): array
    {
        return [
            'id'                => $user->id,
            'name'              => $user->name,
            'email'             => $user->email,
            'phone'             => $user->phone ?? null,
            'avatar'            => $user->avatar ?? null,
            'role'              => $user->getRawOriginal('role') ?? $user->getAttributes()['role'] ?? 'user',
            'is_active'         => (bool) $user->is_active,
            'email_verified_at' => $user->email_verified_at,
            'last_login_at'     => $user->last_login_at,
            'created_at'        => $user->created_at,
            'permissions'       => $this->getUserPermissions($user),
        ];
    }

    private function getUserPermissions(User $user): array
    {
        try {
            return $user->userPermissions()->pluck('permission')->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }
}