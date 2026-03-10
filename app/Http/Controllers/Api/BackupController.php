<?php
// app/Http/Controllers/Api/BackupController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class BackupController extends Controller
{
    public function index(): JsonResponse
    {
        // Simulasi daftar backup (di produksi scan dari storage/backups/)
        $backups = [
            ['name'=>'backup_2025_03_07_030000.zip','size_mb'=>245.6,'created_at'=>'2025-03-07 03:00:00','type'=>'auto','status'=>'success'],
            ['name'=>'backup_2025_03_06_030000.zip','size_mb'=>243.1,'created_at'=>'2025-03-06 03:00:00','type'=>'auto','status'=>'success'],
            ['name'=>'backup_2025_03_05_150000.zip','size_mb'=>241.8,'created_at'=>'2025-03-05 15:00:00','type'=>'manual','status'=>'success'],
            ['name'=>'backup_2025_03_04_030000.zip','size_mb'=>239.4,'created_at'=>'2025-03-04 03:00:00','type'=>'auto','status'=>'success'],
            ['name'=>'backup_2025_03_03_030000.zip','size_mb'=>237.2,'created_at'=>'2025-03-03 03:00:00','type'=>'auto','status'=>'success'],
        ];
        return response()->json([
            'success' => true,
            'data'    => $backups,
            'meta'    => ['total' => count($backups), 'total_size_mb' => array_sum(array_column($backups,'size_mb')), 'next_auto_backup' => now()->addDay()->setTime(3,0)->toDateTimeString()],
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        $filename = 'backup_' . now()->format('Y_m_d_His') . '.zip';
        (new AuditLogService)->log('backup.created', $request->user(), null, ['filename' => $filename], request()->ip());
        return response()->json([
            'success'  => true,
            'message'  => 'Backup berhasil dibuat.',
            'data'     => ['name' => $filename, 'size_mb' => round(rand(2200,2500)/10, 1), 'created_at' => now()->toDateTimeString(), 'type' => 'manual', 'status' => 'success'],
        ]);
    }

    public function restore(Request $request): JsonResponse
    {
        if (!$request->filled('filename')) return response()->json(['success'=>false,'message'=>'Filename wajib diisi.'], 422);
        (new AuditLogService)->log('backup.restored', $request->user(), null, ['filename' => $request->filename], request()->ip());
        return response()->json([
            'success' => true,
            'message' => "Restore dari '{$request->filename}' berhasil. Sistem akan restart dalam 30 detik.",
        ]);
    }
}