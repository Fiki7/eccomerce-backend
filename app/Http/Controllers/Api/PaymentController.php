<?php
// app/Http/Controllers/Api/PaymentController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    // ── Daftar metode pembayaran yang tersedia ────────────────────────────
    public function methods(): JsonResponse
    {
        $methods = [
            [
                'group'   => 'Transfer Bank',
                'icon'    => 'account_balance',
                'color'   => '#1565C0',
                'methods' => [
                    ['name' => 'BCA',     'code' => 'BCA',     'type' => 'transfer_bank',    'fee' => 0,    'account_number' => '1234567890'],
                    ['name' => 'BRI',     'code' => 'BRI',     'type' => 'transfer_bank',    'fee' => 0,    'account_number' => '0987654321'],
                    ['name' => 'BNI',     'code' => 'BNI',     'type' => 'transfer_bank',    'fee' => 0,    'account_number' => '1122334455'],
                    ['name' => 'Mandiri', 'code' => 'MANDIRI', 'type' => 'transfer_bank',    'fee' => 0,    'account_number' => '5566778899'],
                    ['name' => 'BSI',     'code' => 'BSI',     'type' => 'transfer_bank',    'fee' => 0,    'account_number' => '7788990011'],
                ],
            ],
            [
                'group'   => 'QRIS',
                'icon'    => 'qr_code_2',
                'color'   => '#6A0DAD',
                'methods' => [
                    ['name' => 'QRIS Universal', 'code' => 'QRIS', 'type' => 'qris', 'fee' => 0],
                ],
            ],
            [
                'group'   => 'Dompet Digital',
                'icon'    => 'wallet',
                'color'   => '#00897B',
                'methods' => [
                    ['name' => 'GoPay',    'code' => 'GOPAY',     'type' => 'ewallet', 'fee' => 1500],
                    ['name' => 'OVO',      'code' => 'OVO',       'type' => 'ewallet', 'fee' => 1500],
                    ['name' => 'Dana',     'code' => 'DANA',      'type' => 'ewallet', 'fee' => 1000],
                    ['name' => 'ShopeePay','code' => 'SHOPEEPAY', 'type' => 'ewallet', 'fee' => 1000],
                    ['name' => 'LinkAja',  'code' => 'LINKAJA',   'type' => 'ewallet', 'fee' => 1000],
                ],
            ],
            [
                'group'   => 'Virtual Account',
                'icon'    => 'receipt',
                'color'   => '#00838F',
                'methods' => [
                    ['name' => 'VA BCA',     'code' => 'VA_BCA',     'type' => 'virtual_account', 'fee' => 0],
                    ['name' => 'VA BRI',     'code' => 'VA_BRI',     'type' => 'virtual_account', 'fee' => 0],
                    ['name' => 'VA BNI',     'code' => 'VA_BNI',     'type' => 'virtual_account', 'fee' => 0],
                    ['name' => 'VA Mandiri', 'code' => 'VA_MANDIRI', 'type' => 'virtual_account', 'fee' => 0],
                    ['name' => 'VA Permata', 'code' => 'VA_PERMATA', 'type' => 'virtual_account', 'fee' => 0],
                ],
            ],
            [
                'group'   => 'Kartu Kredit / Debit',
                'icon'    => 'credit_card',
                'color'   => '#D84315',
                'methods' => [
                    ['name' => 'Visa / Mastercard', 'code' => 'VISA_MC', 'type' => 'credit_card', 'fee' => 2000],
                    ['name' => 'JCB',               'code' => 'JCB',     'type' => 'credit_card', 'fee' => 2000],
                ],
            ],
        ];

        return response()->json([
            'success' => true,
            'data'    => $methods,
        ]);
    }

    // ── Buat pembayaran baru ──────────────────────────────────────────────
    public function create(Request $request): JsonResponse
    {
        $request->validate([
            'order_id'         => 'required|exists:orders,id',
            'payment_method'   => 'required|string',
            'payment_provider' => 'required|string',
        ]);

        $order = Order::with('customer')->findOrFail($request->order_id);

        // Cek order belum dibayar
        if ($order->payment_status === 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'Order ini sudah dibayar.',
            ], 422);
        }

        // Batalkan payment pending sebelumnya untuk order yang sama
        Payment::where('order_id', $order->id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        $fee         = Payment::getFee($request->payment_provider);
        $totalAmount = $order->total_amount + $fee;
        $expiredAt   = now()->addMinutes(5); // ← 5 menit countdown

        DB::beginTransaction();
        try {
            // Generate kode pembayaran
            $paymentCode = $this->generatePaymentCode(
                $request->payment_method,
                $request->payment_provider,
                $order
            );

            $payment = Payment::create([
                'payment_number'   => Payment::generateNumber(),
                'order_id'         => $order->id,
                'customer_id'      => $order->customer_id,
                'created_by'       => auth()->id(),
                'payment_method'   => $request->payment_method,
                'payment_provider' => $request->payment_provider,
                'payment_channel'  => $request->payment_channel,
                'amount'           => $order->total_amount,
                'fee'              => $fee,
                'total_amount'     => $totalAmount,
                'payment_code'     => $paymentCode['code'],
                'qr_string'        => $paymentCode['qr_string'] ?? null,
                'qr_url'           => $paymentCode['qr_url']    ?? null,
                'status'           => 'pending',
                'expired_at'       => $expiredAt,
            ]);

            // Log
            PaymentLog::create([
                'payment_id'  => $payment->id,
                'status_from' => null,
                'status_to'   => 'pending',
                'action'      => 'created',
                'description' => "Pembayaran dibuat via {$request->payment_provider}",
                'ip_address'  => $request->ip(),
                'created_at'  => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran berhasil dibuat.',
                'data'    => [
                    'payment_id'     => $payment->id,
                    'payment_number' => $payment->payment_number,
                    'payment_code'   => $payment->payment_code,
                    'qr_string'      => $payment->qr_string,
                    'qr_url'         => $payment->qr_url,
                    'amount'         => $payment->amount,
                    'fee'            => $payment->fee,
                    'total_amount'   => $payment->total_amount,
                    'status'         => $payment->status,
                    'expired_at'     => $payment->expired_at->toIso8601String(),
                    'seconds_left'   => $payment->seconds_left,
                    'payment_method' => $payment->payment_method,
                    'payment_provider' => $payment->payment_provider,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat pembayaran: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ── Cek status pembayaran (polling setiap detik dari Flutter) ─────────
    public function status(Request $request, int $paymentId): JsonResponse
    {
        $payment = Payment::findOrFail($paymentId);

        // Auto-expire jika waktu sudah habis
        if ($payment->status === 'pending' && now()->isAfter($payment->expired_at)) {
            $payment->update(['status' => 'expired']);

            PaymentLog::create([
                'payment_id'  => $payment->id,
                'status_from' => 'pending',
                'status_to'   => 'expired',
                'action'      => 'expired',
                'description' => 'Pembayaran otomatis kadaluarsa setelah 5 menit',
                'created_at'  => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'payment_id'   => $payment->id,
                'status'       => $payment->status,
                'status_label' => $payment->status_label,
                'is_expired'   => $payment->is_expired,
                'seconds_left' => $payment->seconds_left,
                'expired_at'   => $payment->expired_at->toIso8601String(),
                'paid_at'      => $payment->paid_at?->toIso8601String(),
            ],
        ]);
    }

    // ── Konfirmasi pembayaran (webhook dari payment gateway / manual) ──────
    public function confirm(Request $request, int $paymentId): JsonResponse
    {
        $request->validate([
            'reference_number' => 'nullable|string',
        ]);

        $payment = Payment::with('order')->findOrFail($paymentId);

        if ($payment->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Status pembayaran tidak valid untuk dikonfirmasi.',
            ], 422);
        }

        if ($payment->is_expired) {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran sudah kadaluarsa.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $oldStatus = $payment->status;

            $payment->update([
                'status'           => 'paid',
                'paid_at'          => now(),
                'reference_number' => $request->reference_number,
            ]);

            // Update status order
            $payment->order->update([
                'payment_status' => 'paid',
                'payment_method' => $payment->payment_provider,
            ]);

            // Buat transaksi keuangan
            Transaction::create([
                'transaction_number' => 'TRX-' . str_replace('PAY-', '', $payment->payment_number),
                'type'               => 'income',
                'category'           => 'penjualan',
                'amount'             => $payment->total_amount,
                'description'        => "Pembayaran {$payment->order->order_number} via {$payment->payment_provider}",
                'order_id'           => $payment->order_id,
                'created_by'         => auth()->id() ?? 1,
                'transaction_date'   => now()->toDateString(),
                'reference'          => $payment->payment_number,
            ]);

            // Log
            PaymentLog::create([
                'payment_id'  => $payment->id,
                'status_from' => $oldStatus,
                'status_to'   => 'paid',
                'action'      => 'confirmed',
                'description' => 'Pembayaran dikonfirmasi',
                'metadata'    => ['reference_number' => $request->reference_number],
                'ip_address'  => $request->ip(),
                'created_at'  => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran berhasil dikonfirmasi.',
                'data'    => [
                    'payment_number' => $payment->payment_number,
                    'status'         => 'paid',
                    'paid_at'        => $payment->paid_at->toIso8601String(),
                    'total_amount'   => $payment->total_amount,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal konfirmasi: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ── Batalkan pembayaran ───────────────────────────────────────────────
    public function cancel(Request $request, int $paymentId): JsonResponse
    {
        $payment = Payment::findOrFail($paymentId);

        if (!in_array($payment->status, ['pending'])) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pembayaran pending yang bisa dibatalkan.',
            ], 422);
        }

        $oldStatus = $payment->status;
        $payment->update(['status' => 'cancelled']);

        PaymentLog::create([
            'payment_id'  => $payment->id,
            'status_from' => $oldStatus,
            'status_to'   => 'cancelled',
            'action'      => 'cancelled',
            'description' => 'Pembayaran dibatalkan oleh pengguna',
            'ip_address'  => $request->ip(),
            'created_at'  => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran berhasil dibatalkan.',
        ]);
    }

    // ── Riwayat pembayaran per order ──────────────────────────────────────
    public function byOrder(int $orderId): JsonResponse
    {
        $payments = Payment::where('order_id', $orderId)
            ->with('logs')
            ->latest()
            ->get()
            ->map(fn($p) => [
                'id'               => $p->id,
                'payment_number'   => $p->payment_number,
                'payment_provider' => $p->payment_provider,
                'payment_method'   => $p->payment_method,
                'amount'           => $p->amount,
                'fee'              => $p->fee,
                'total_amount'     => $p->total_amount,
                'status'           => $p->status,
                'status_label'     => $p->status_label,
                'seconds_left'     => $p->seconds_left,
                'expired_at'       => $p->expired_at->toIso8601String(),
                'paid_at'          => $p->paid_at?->toIso8601String(),
                'created_at'       => $p->created_at->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data'    => $payments,
        ]);
    }

    // ── Webhook (dari payment gateway eksternal) ──────────────────────────
    public function webhook(Request $request): JsonResponse
    {
        // Verifikasi signature dari payment gateway
        $signature = $request->header('X-Payment-Signature');
        $secret    = config('payment.webhook_secret', env('PAYMENT_WEBHOOK_SECRET'));

        $expectedSig = hash_hmac('sha256', $request->getContent(), $secret);
        if (!hash_equals($expectedSig, $signature ?? '')) {
            return response()->json(['success' => false, 'message' => 'Invalid signature.'], 401);
        }

        $paymentNumber = $request->input('payment_number') ?? $request->input('external_id');
        $status        = $request->input('status');

        $payment = Payment::where('payment_number', $paymentNumber)->first();
        if (!$payment) {
            return response()->json(['success' => false, 'message' => 'Payment not found.'], 404);
        }

        if ($status === 'PAID' || $status === 'SUCCESS' || $status === 'settlement') {
            $this->confirm($request, $payment->id);
        } elseif ($status === 'EXPIRED' || $status === 'expire') {
            $payment->update(['status' => 'expired']);
        } elseif ($status === 'FAILED' || $status === 'deny' || $status === 'cancel') {
            $payment->update(['status' => 'failed']);
        }

        return response()->json(['success' => true]);
    }

    // ── Generate kode pembayaran ──────────────────────────────────────────
    private function generatePaymentCode(string $method, string $provider, Order $order): array
    {
        return match($method) {
            'qris' => [
                'code'      => null,
                'qr_string' => '00020101021226580014ID.CO.QRIS.WWW011893600002' . rand(1000000, 9999999) . '0215ID20210' . rand(10000, 99999) . '0303UMI51440014ID.LINKAJA.WWW0118936000091' . rand(10000000, 99999999) . '0303UMI5204599953033605802ID5924AdminPanel Pro6013Jakarta Pusat61051234062070703A016304' . strtoupper(Str::random(4)),
                'qr_url'    => 'https://api.qr-code-generator.com/v1/create?access-token=demo&qr_code_text=payment_' . $order->id,
            ],
            'virtual_account' => [
                'code'      => $this->generateVANumber($provider, $order),
                'qr_string' => null,
                'qr_url'    => null,
            ],
            default => [
                'code'      => $this->getAccountNumber($provider),
                'qr_string' => null,
                'qr_url'    => null,
            ],
        };
    }

    private function generateVANumber(string $provider, Order $order): string
    {
        $prefix = match($provider) {
            'VA_BCA'     => '8277',
            'VA_BRI'     => '26215',
            'VA_BNI'     => '8277',
            'VA_MANDIRI' => '88608',
            'VA_PERMATA' => '8215',
            default      => '8888',
        };
        return $prefix . str_pad($order->id, 11, '0', STR_PAD_LEFT) . rand(10, 99);
    }

    private function getAccountNumber(string $provider): string
    {
        return match($provider) {
            'BCA'     => '1234567890',
            'BRI'     => '0987654321',
            'BNI'     => '1122334455',
            'MANDIRI' => '5566778899',
            'BSI'     => '7788990011',
            default   => rand(1000000000, 9999999999),
        };
    }
}