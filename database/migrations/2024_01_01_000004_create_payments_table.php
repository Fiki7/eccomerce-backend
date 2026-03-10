<?php
// database/migrations/2024_01_01_000004_create_payments_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Tabel utama pembayaran ────────────────────────────────────────
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number')->unique();          // PAY-2025-0001
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('created_by')->nullable();

            // Metode & provider
            $table->string('payment_method');                    // transfer_bank, qris, ewallet, virtual_account, credit_card
            $table->string('payment_provider');                  // BCA, BRI, GoPay, OVO, QRIS, dll
            $table->string('payment_channel')->nullable();       // atm, mobile_banking, dll

            // Nominal
            $table->decimal('amount', 15, 2);                   // nominal order
            $table->decimal('fee', 15, 2)->default(0);          // biaya layanan
            $table->decimal('total_amount', 15, 2);             // amount + fee

            // Kode & token pembayaran
            $table->string('payment_code')->nullable();          // nomor VA / kode bayar
            $table->string('qr_string', 1000)->nullable();      // string QRIS
            $table->string('qr_url')->nullable();               // URL gambar QR

            // Status & waktu
            $table->enum('status', [
                'pending',    // menunggu pembayaran
                'paid',       // sudah dibayar
                'expired',    // kadaluarsa (5 menit)
                'failed',     // gagal
                'cancelled',  // dibatalkan user
                'refunded',   // dikembalikan
            ])->default('pending');

            $table->datetime('expired_at');                      // expired 5 menit dari created
            $table->datetime('paid_at')->nullable();             // waktu bayar berhasil

            // Verifikasi & referensi
            $table->string('reference_number')->nullable();      // nomor referensi dari bank/provider
            $table->string('settlement_number')->nullable();     // nomor settlement
            $table->json('payment_response')->nullable();        // raw response dari payment gateway
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('order_id')->references('id')->on('orders');
            $table->foreign('customer_id')->references('id')->on('customers');
            $table->index(['status', 'expired_at']);
            $table->index(['order_id', 'status']);
            $table->index('payment_number');
        });

        // ── Log history status pembayaran ─────────────────────────────────
        Schema::create('payment_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id');
            $table->string('status_from')->nullable();
            $table->string('status_to');
            $table->string('action');                            // created, confirmed, expired, cancelled
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address')->nullable();
            $table->datetime('created_at')->useCurrent();

            $table->foreign('payment_id')->references('id')->on('payments')->cascadeOnDelete();
            $table->index(['payment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_logs');
        Schema::dropIfExists('payments');
    }
};