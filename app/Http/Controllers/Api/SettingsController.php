<?php
// app/Http/Controllers/Api/SettingsController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class SettingsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $group    = $request->get('group');
        $query    = DB::table('system_settings');
        if ($group) $query->where('group', $group);
        // Non-super-admin hanya lihat public settings
        if (!$request->user()->isSuperAdmin()) $query->where('is_public', true);

        $settings = $query->get()->groupBy('group');

        return response()->json(['success' => true, 'data' => $settings]);
    }

    public function update(Request $request): JsonResponse
    {
        $settings = $request->input('settings', []);
        if (empty($settings)) return response()->json(['success' => false, 'message' => 'Tidak ada setting yang dikirim.'], 422);

        $updated = [];
        foreach ($settings as $key => $value) {
            $existing = DB::table('system_settings')->where('key', $key)->first();
            if (!$existing) continue;

            DB::table('system_settings')->where('key', $key)->update([
                'value'      => is_array($value) ? json_encode($value) : (string) $value,
                'updated_at' => now(),
            ]);
            $updated[] = $key;
        }

        Cache::forget('system_settings');

        (new AuditLogService)->log('settings.updated', $request->user(), null,
            ['updated_keys' => $updated], request()->ip());

        return response()->json([
            'success' => true,
            'message' => count($updated) . ' setting berhasil diperbarui.',
            'updated' => $updated,
        ]);
    }

    public function systemInfo(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'app'      => ['name' => config('app.name'), 'version' => '1.0.0', 'env' => config('app.env'), 'debug' => config('app.debug'), 'url' => config('app.url'), 'timezone' => config('app.timezone')],
                'php'      => ['version' => phpversion(), 'extensions' => get_loaded_extensions()],
                'database' => ['driver' => config('database.default'), 'version' => DB::select('SELECT VERSION() as v')[0]->v ?? 'unknown'],
                'server'   => ['os' => php_uname('s') . ' ' . php_uname('r'), 'web_server' => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown', 'memory_limit' => ini_get('memory_limit'), 'max_upload' => ini_get('upload_max_filesize')],
                'storage'  => ['disk_free_gb' => round(disk_free_space('/') / 1073741824, 1), 'disk_total_gb' => round(disk_total_space('/') / 1073741824, 1)],
                'cache'    => ['driver' => config('cache.default')],
                'queue'    => ['driver' => config('queue.default')],
            ],
        ]);
    }
}