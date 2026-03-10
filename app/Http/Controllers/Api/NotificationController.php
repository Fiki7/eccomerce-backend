<?php
// app/Http/Controllers/Api/NotificationController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $query  = DB::table('notifications')
            ->where('notifiable_id', $userId)
            ->where('notifiable_type', 'App\\Models\\User')
            ->orderByDesc('created_at');

        if ($request->filled('type'))  $query->where('type', 'like', "%{$request->type}%");
        if ($request->boolean('unread')) $query->whereNull('read_at');

        $notifications = $query->paginate(min((int)$request->get('per_page', 20), 100));

        // Parse data JSON
        $notifications->getCollection()->transform(function ($n) {
            $n->data    = json_decode($n->data, true);
            $n->is_read = !is_null($n->read_at);
            return $n;
        });

        $unreadCount = DB::table('notifications')
            ->where('notifiable_id', $userId)
            ->where('notifiable_type', 'App\\Models\\User')
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success'      => true,
            'data'         => $notifications,
            'unread_count' => $unreadCount,
        ]);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $updated = DB::table('notifications')
            ->where('id', $id)
            ->where('notifiable_id', $request->user()->id)
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => (bool) $updated,
            'message' => $updated ? 'Notifikasi ditandai sudah dibaca.' : 'Notifikasi tidak ditemukan.',
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $count = DB::table('notifications')
            ->where('notifiable_id', $request->user()->id)
            ->where('notifiable_type', 'App\\Models\\User')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => "$count notifikasi ditandai sudah dibaca.",
            'count'   => $count,
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $deleted = DB::table('notifications')
            ->where('id', $id)
            ->where('notifiable_id', $request->user()->id)
            ->delete();

        return response()->json([
            'success' => (bool) $deleted,
            'message' => $deleted ? 'Notifikasi dihapus.' : 'Notifikasi tidak ditemukan.',
        ]);
    }

    // Helper: kirim notifikasi ke user (dipanggil dari controller lain)
    public static function send(int $userId, string $type, array $data): void
    {
        DB::table('notifications')->insert([
            'id'             => Str::uuid(),
            'type'           => $type,
            'notifiable_type'=> 'App\\Models\\User',
            'notifiable_id'  => $userId,
            'data'           => json_encode($data),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }
}