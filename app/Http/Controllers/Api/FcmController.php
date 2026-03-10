<?php
// app/Http/Controllers/Api/FcmController.php
// ════════════════════════════════════════════════════════════════════════════
// FCM CONTROLLER — Kirim push notification ke Flutter via Firebase
// ════════════════════════════════════════════════════════════════════════════

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmController extends Controller
{
    // ── URL FCM v1 API ────────────────────────────────────────────────────
    private string $fcmUrl;

    public function __construct()
    {
        $projectId    = config('services.firebase.project_id');
        $this->fcmUrl = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
    }

    // ════════════════════════════════════════════════════════════════════════
    // 1. SIMPAN/UPDATE DEVICE TOKEN
    // POST /api/v1/device-tokens
    // ════════════════════════════════════════════════════════════════════════
    public function saveToken(Request $request)
    {
        $request->validate([
            'token'       => 'required|string',
            'platform'    => 'nullable|in:android,ios,web',
            'device_name' => 'nullable|string|max:100',
        ]);

        $userId = $request->user()->id;

        // Upsert: update kalau token sudah ada untuk user ini
        DB::table('device_tokens')->updateOrInsert(
            ['user_id' => $userId],
            [
                'token'       => $request->token,
                'platform'    => $request->platform ?? 'android',
                'device_name' => $request->device_name ?? 'Unknown',
                'updated_at'  => now(),
                'created_at'  => now(),
            ]
        );

        return response()->json(['message' => 'Token berhasil disimpan']);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 2. KIRIM NOTIFIKASI KE USER TERTENTU
    // POST /api/v1/notifications/send
    // Body: { user_id, title, body, type, data }
    // ════════════════════════════════════════════════════════════════════════
    public function sendToUser(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'title'   => 'required|string|max:100',
            'body'    => 'required|string|max:300',
            'type'    => 'nullable|string',
            'data'    => 'nullable|array',
        ]);

        $tokenRow = DB::table('device_tokens')
            ->where('user_id', $request->user_id)
            ->first();

        if (!$tokenRow) {
            return response()->json(['message' => 'Device token tidak ditemukan'], 404);
        }

        $result = $this->sendFcm(
            token: $tokenRow->token,
            title: $request->title,
            body:  $request->body,
            data:  array_merge(['type' => $request->type ?? 'general'], $request->data ?? []),
        );

        // Simpan ke tabel notifications
        DB::table('notifications')->insert([
            'user_id'    => $request->user_id,
            'type'       => $request->type ?? 'general',
            'title'      => $request->title,
            'body'       => $request->body,
            'data'       => json_encode($request->data ?? []),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Notifikasi terkirim',
            'fcm'     => $result,
        ]);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 3. BROADCAST KE TOPIC
    // POST /api/v1/notifications/broadcast
    // Body: { topic, title, body, type, data }
    // ════════════════════════════════════════════════════════════════════════
    public function broadcast(Request $request)
    {
        $request->validate([
            'topic' => 'required|string',
            'title' => 'required|string|max:100',
            'body'  => 'required|string|max:300',
            'type'  => 'nullable|string',
            'data'  => 'nullable|array',
        ]);

        $result = $this->sendFcmTopic(
            topic: $request->topic,
            title: $request->title,
            body:  $request->body,
            data:  array_merge(['type' => $request->type ?? 'broadcast'], $request->data ?? []),
        );

        return response()->json([
            'message' => "Broadcast ke topic '{$request->topic}' berhasil",
            'fcm'     => $result,
        ]);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 4. KIRIM KE SEMUA ADMIN (untuk alert sistem)
    // POST /api/v1/notifications/notify-admins
    // ════════════════════════════════════════════════════════════════════════
    public function notifyAdmins(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:100',
            'body'  => 'required|string|max:300',
            'type'  => 'nullable|string',
            'data'  => 'nullable|array',
        ]);

        // Ambil semua token milik admin & super_admin
        $tokens = DB::table('device_tokens')
            ->join('users', 'device_tokens.user_id', '=', 'users.id')
            ->whereIn('users.role', ['admin', 'super_admin'])
            ->pluck('device_tokens.token')
            ->toArray();

        if (empty($tokens)) {
            return response()->json(['message' => 'Tidak ada admin yang terdaftar'], 404);
        }

        $results = [];
        foreach ($tokens as $token) {
            $results[] = $this->sendFcm(
                token: $token,
                title: $request->title,
                body:  $request->body,
                data:  array_merge(['type' => $request->type ?? 'admin_alert'], $request->data ?? []),
            );
        }

        return response()->json([
            'message'   => 'Notifikasi terkirim ke ' . count($tokens) . ' admin',
            'sent'      => count(array_filter($results, fn($r) => $r['success'])),
            'failed'    => count(array_filter($results, fn($r) => !$r['success'])),
        ]);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 5. TRIGGER OTOMATIS (dipanggil dari controller lain)
    // ════════════════════════════════════════════════════════════════════════

    // Notif order baru → semua admin
    public static function notifyNewOrder(array $order): void
    {
        $fcm = new self();
        $fcm->sendFcmTopic(
            topic: 'new_orders',
            title: '🛒 Order Baru Masuk!',
            body:  "Order #{$order['order_number']} dari {$order['customer_name']} — Rp " .
                   number_format($order['total'], 0, ',', '.'),
            data:  ['type' => 'new_order', 'id' => (string)$order['id']],
        );
    }

    // Notif stok hampir habis
    public static function notifyLowStock(array $product): void
    {
        $fcm = new self();
        $fcm->sendFcmTopic(
            topic: 'low_stock',
            title: '⚠️ Stok Hampir Habis',
            body:  "Produk \"{$product['name']}\" tersisa {$product['stock']} unit",
            data:  ['type' => 'low_stock', 'id' => (string)$product['id']],
        );
    }

    // Notif review baru
    public static function notifyNewReview(array $review): void
    {
        $fcm = new self();
        $fcm->sendFcmTopic(
            topic: 'new_reviews',
            title: '⭐ Review Baru',
            body:  "{$review['customer_name']} memberikan bintang {$review['rating']} " .
                   "untuk {$review['product_name']}",
            data:  ['type' => 'new_review', 'id' => (string)$review['id']],
        );
    }

    // Notif pembayaran dikonfirmasi → ke customer
    public static function notifyPaymentConfirmed(int $userId, array $order): void
    {
        $fcm = new self();
        $tokenRow = DB::table('device_tokens')->where('user_id', $userId)->first();
        if (!$tokenRow) return;

        $fcm->sendFcm(
            token: $tokenRow->token,
            title: '✅ Pembayaran Dikonfirmasi',
            body:  "Pembayaran order #{$order['order_number']} berhasil dikonfirmasi",
            data:  ['type' => 'payment_confirmed', 'id' => (string)$order['id']],
        );
    }

    // ════════════════════════════════════════════════════════════════════════
    // PRIVATE: Kirim FCM ke satu token
    // ════════════════════════════════════════════════════════════════════════
    private function sendFcm(string $token, string $title, string $body, array $data = []): array
    {
        try {
            $accessToken = $this->getAccessToken();

            $payload = [
                'message' => [
                    'token'        => $token,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data'         => array_map('strval', $data),
                    'android'      => [
                        'notification' => [
                            'channel_id' => 'adminpanel_high_importance',
                            'priority'   => 'high',
                        ],
                        'priority' => 'high',
                    ],
                    'apns' => [
                        'payload' => [
                            'aps' => ['sound' => 'default', 'badge' => 1],
                        ],
                    ],
                ],
            ];

            $response = Http::withToken($accessToken)
                ->post($this->fcmUrl, $payload);

            return ['success' => $response->successful(), 'response' => $response->json()];
        } catch (\Exception $e) {
            Log::error('FCM Error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // PRIVATE: Kirim FCM ke topic
    // ════════════════════════════════════════════════════════════════════════
    private function sendFcmTopic(string $topic, string $title, string $body, array $data = []): array
    {
        try {
            $accessToken = $this->getAccessToken();

            $payload = [
                'message' => [
                    'topic'        => $topic,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data'         => array_map('strval', $data),
                    'android'      => [
                        'notification' => ['channel_id' => 'adminpanel_high_importance'],
                        'priority'     => 'high',
                    ],
                ],
            ];

            $response = Http::withToken($accessToken)
                ->post($this->fcmUrl, $payload);

            return ['success' => $response->successful(), 'response' => $response->json()];
        } catch (\Exception $e) {
            Log::error('FCM Topic Error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // PRIVATE: Ambil OAuth2 access token dari service account
    // ════════════════════════════════════════════════════════════════════════
    private function getAccessToken(): string
    {
        $serviceAccount = json_decode(
            file_get_contents(storage_path('app/firebase/service-account.json')),
            true
        );

        $now = time();
        $payload = [
            'iss'   => $serviceAccount['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ];

        // Encode JWT
        $header    = base64url_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims    = base64url_encode(json_encode($payload));
        $signature = '';
        openssl_sign("$header.$claims", $signature, $serviceAccount['private_key'], 'SHA256');
        $jwt = "$header.$claims." . base64url_encode($signature);

        // Exchange JWT → access token
        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]);

        return $response->json('access_token');
    }
}

// Helper
if (!function_exists('base64url_encode')) {
    function base64url_encode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}