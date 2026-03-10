<?php
// app/Http/Controllers/Api/AuditLogController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('audit_logs')
            ->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->select('audit_logs.*', 'users.name as user_name', 'users.email as user_email', 'users.role as user_role')
            ->orderByDesc('audit_logs.created_at');

        if ($request->filled('action'))     $query->where('audit_logs.action', 'like', "%{$request->action}%");
        if ($request->filled('user_id'))    $query->where('audit_logs.user_id', $request->user_id);
        if ($request->filled('model_type')) $query->where('audit_logs.model_type', 'like', "%{$request->model_type}%");
        if ($request->filled('date_from'))  $query->whereDate('audit_logs.created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))    $query->whereDate('audit_logs.created_at', '<=', $request->date_to);
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) =>
                $q->where('audit_logs.action', 'like', "%$s%")
                  ->orWhere('users.name', 'like', "%$s%")
                  ->orWhere('audit_logs.ip_address', 'like', "%$s%")
            );
        }

        $logs = $query->paginate(min((int)$request->get('per_page', 20), 100));

        // Parse JSON values
        $logs->getCollection()->transform(function ($log) {
            $log->old_values = $log->old_values ? json_decode($log->old_values, true) : null;
            $log->new_values = $log->new_values ? json_decode($log->new_values, true) : null;
            return $log;
        });

        // Summary by action group
        $summary = DB::table('audit_logs')
            ->selectRaw("LEFT(action, LOCATE('.', action) - 1) as module, COUNT(*) as count")
            ->groupBy('module')
            ->orderByDesc('count')
            ->limit(10)
            ->get();

        return response()->json(['success' => true, 'data' => $logs, 'summary' => $summary]);
    }

    public function systemLogs(Request $request): JsonResponse
    {
        // Simulasi system logs (di produksi baca dari storage/logs/laravel.log)
        $level  = $request->get('level', 'all'); // error|warning|info|all
        $limit  = min((int)$request->get('limit', 50), 200);

        $fakeLogs = [];
        $levels   = ['ERROR','WARNING','INFO','DEBUG'];
        $messages = [
            'ERROR'   => ['Database connection timeout','Failed to send email notification','Payment webhook signature mismatch','Queue job failed after 3 retries'],
            'WARNING' => ['Memory usage above 80%','Slow query detected (>2s)','Rate limit reached for IP','Cache miss rate high'],
            'INFO'    => ['User logged in','Order status updated','Backup completed successfully','Scheduled task ran successfully'],
            'DEBUG'   => ['Cache cleared','Session expired','Config cached','Route cache refreshed'],
        ];

        for ($i = 0; $i < $limit; $i++) {
            $lvl = $levels[array_rand($levels)];
            if ($level !== 'all' && strtolower($lvl) !== $level) continue;
            $fakeLogs[] = [
                'timestamp' => now()->subMinutes(rand(1,10080))->toIso8601String(),
                'level'     => $lvl,
                'message'   => $messages[$lvl][array_rand($messages[$lvl])],
                'context'   => ['file' => 'laravel.log', 'line' => rand(100, 5000)],
            ];
        }

        usort($fakeLogs, fn($a,$b) => $b['timestamp'] <=> $a['timestamp']);

        return response()->json([
            'success' => true,
            'data'    => array_slice($fakeLogs, 0, $limit),
            'meta'    => [
                'total_errors'   => rand(5,  50),
                'total_warnings' => rand(10, 100),
                'log_size_mb'    => round(rand(1,500)/10, 1),
                'log_file'       => storage_path('logs/laravel.log'),
            ],
        ]);
    }
}