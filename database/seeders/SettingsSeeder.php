<?php
// database/seeders/SettingsSeeder.php
namespace Database\Seeders;

use App\Models\SystemSetting;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. System Settings ────────────────────────────────────────
        $settings = [
            // General
            ['key' => 'app_name',           'value' => 'AdminPanel Pro',                    'type' => 'string',  'group' => 'general',   'label' => 'Nama Aplikasi',           'is_public' => true],
            ['key' => 'app_description',    'value' => 'Sistem manajemen admin multi-role',  'type' => 'string',  'group' => 'general',   'label' => 'Deskripsi Aplikasi',      'is_public' => true],
            ['key' => 'app_email',          'value' => 'admin@adminpanel.com',               'type' => 'string',  'group' => 'general',   'label' => 'Email Aplikasi',          'is_public' => true],
            ['key' => 'app_phone',          'value' => '+62-21-5551234',                     'type' => 'string',  'group' => 'general',   'label' => 'Telepon',                 'is_public' => true],
            ['key' => 'app_address',        'value' => 'Jl. Sudirman No.1, Jakarta Pusat',  'type' => 'string',  'group' => 'general',   'label' => 'Alamat',                  'is_public' => true],
            ['key' => 'app_logo',           'value' => '',                                   'type' => 'string',  'group' => 'general',   'label' => 'Logo Aplikasi',           'is_public' => true],
            ['key' => 'timezone',           'value' => 'Asia/Jakarta',                       'type' => 'string',  'group' => 'general',   'label' => 'Timezone',                'is_public' => false],
            ['key' => 'maintenance_mode',   'value' => 'false',                              'type' => 'boolean', 'group' => 'general',   'label' => 'Mode Maintenance',        'is_public' => false],

            // Finance
            ['key' => 'currency',           'value' => 'IDR',                                'type' => 'string',  'group' => 'finance',   'label' => 'Mata Uang',               'is_public' => true],
            ['key' => 'currency_symbol',    'value' => 'Rp',                                 'type' => 'string',  'group' => 'finance',   'label' => 'Simbol Mata Uang',        'is_public' => true],
            ['key' => 'tax_rate',           'value' => '10',                                 'type' => 'number',  'group' => 'finance',   'label' => 'Tarif Pajak (%)',         'is_public' => false],
            ['key' => 'shipping_fee',       'value' => '15000',                              'type' => 'number',  'group' => 'finance',   'label' => 'Ongkos Kirim Default',    'is_public' => false],

            // Inventory
            ['key' => 'low_stock_threshold','value' => '10',                                 'type' => 'number',  'group' => 'inventory', 'label' => 'Batas Stok Rendah',       'is_public' => false],
            ['key' => 'auto_reorder',       'value' => 'false',                              'type' => 'boolean', 'group' => 'inventory', 'label' => 'Auto Reorder Stok',       'is_public' => false],

            // Auth
            ['key' => 'allow_registration', 'value' => 'true',                               'type' => 'boolean', 'group' => 'auth',      'label' => 'Izinkan Registrasi',      'is_public' => false],
            ['key' => 'email_verification', 'value' => 'false',                              'type' => 'boolean', 'group' => 'auth',      'label' => 'Verifikasi Email',        'is_public' => false],
            ['key' => 'max_login_attempts', 'value' => '5',                                  'type' => 'number',  'group' => 'auth',      'label' => 'Maks Percobaan Login',    'is_public' => false],
            ['key' => 'session_lifetime',   'value' => '43200',                              'type' => 'number',  'group' => 'auth',      'label' => 'Durasi Sesi (menit)',     'is_public' => false],

            // Display
            ['key' => 'items_per_page',     'value' => '15',                                 'type' => 'number',  'group' => 'display',   'label' => 'Item Per Halaman',        'is_public' => false],
            ['key' => 'date_format',        'value' => 'd M Y',                              'type' => 'string',  'group' => 'display',   'label' => 'Format Tanggal',          'is_public' => false],
            ['key' => 'datetime_format',    'value' => 'd M Y H:i',                          'type' => 'string',  'group' => 'display',   'label' => 'Format Tanggal & Waktu',  'is_public' => false],

            // Notifications
            ['key' => 'email_notifications','value' => 'true',                               'type' => 'boolean', 'group' => 'notifications', 'label' => 'Notifikasi Email',    'is_public' => false],
            ['key' => 'order_notification', 'value' => 'true',                               'type' => 'boolean', 'group' => 'notifications', 'label' => 'Notif Pesanan Baru',  'is_public' => false],
            ['key' => 'low_stock_notif',    'value' => 'true',                               'type' => 'boolean', 'group' => 'notifications', 'label' => 'Notif Stok Rendah',   'is_public' => false],
        ];

        foreach ($settings as $setting) {
            SystemSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // ── 2. Support Tickets ────────────────────────────────────────
        $user1 = User::where('email', 'ahmad@example.com')->first();
        $user2 = User::where('email', 'budi@example.com')->first();
        $admin = User::where('role', 'admin')->first();

        if ($user1 && !SupportTicket::where('ticket_number', 'TKT-2025-001')->exists()) {
            $t1 = SupportTicket::create([
                'ticket_number' => 'TKT-2025-001',
                'user_id'       => $user1->id,
                'assigned_to'   => $admin?->id,
                'subject'       => 'Produk tidak sesuai pesanan',
                'message'       => 'Saya menerima produk yang berbeda dari yang saya pesan. Mohon bantuan untuk proses pengembalian barang.',
                'status'        => 'open',
                'priority'      => 'high',
                'category'      => 'product',
            ]);

            TicketReply::create([
                'ticket_id'   => $t1->id,
                'user_id'     => $admin->id,
                'message'     => 'Halo Ahmad, kami mohon maaf atas ketidaknyamanan ini. Kami sedang memproses pengembalian Anda dan akan menghubungi Anda dalam 1x24 jam.',
                'is_internal' => false,
            ]);
        }

        if ($user2 && !SupportTicket::where('ticket_number', 'TKT-2025-002')->exists()) {
            $t2 = SupportTicket::create([
                'ticket_number' => 'TKT-2025-002',
                'user_id'       => $user2->id,
                'assigned_to'   => $admin?->id,
                'subject'       => 'Pengiriman terlambat lebih dari 7 hari',
                'message'       => 'Pesanan saya sudah lebih dari 7 hari belum tiba, padahal estimasi pengiriman 3-5 hari kerja.',
                'status'        => 'in_progress',
                'priority'      => 'medium',
                'category'      => 'shipping',
            ]);

            TicketReply::create([
                'ticket_id'   => $t2->id,
                'user_id'     => $admin->id,
                'message'     => 'Halo Budi, kami sudah mengecek status pengiriman Anda. Paket saat ini berada di sortir kota tujuan dan estimasi tiba 1-2 hari kerja.',
                'is_internal' => false,
            ]);
        }

        if ($user1 && !SupportTicket::where('ticket_number', 'TKT-2025-003')->exists()) {
            SupportTicket::create([
                'ticket_number' => 'TKT-2025-003',
                'user_id'       => $user1->id,
                'subject'       => 'Pertanyaan tentang garansi produk elektronik',
                'message'       => 'Apakah semua produk elektronik yang dibeli mendapatkan garansi resmi dari produsen?',
                'status'        => 'resolved',
                'priority'      => 'low',
                'category'      => 'general',
            ]);
        }

        if ($user2 && !SupportTicket::where('ticket_number', 'TKT-2025-004')->exists()) {
            SupportTicket::create([
                'ticket_number' => 'TKT-2025-004',
                'user_id'       => $user2->id,
                'subject'       => 'Gagal melakukan pembayaran kartu kredit',
                'message'       => 'Saya mencoba melakukan pembayaran dengan kartu kredit BCA tetapi selalu gagal di langkah konfirmasi OTP.',
                'status'        => 'open',
                'priority'      => 'urgent',
                'category'      => 'billing',
            ]);
        }

        // ── 3. Audit Logs ─────────────────────────────────────────────
        $superAdmin = User::where('role', 'super_admin')->first();

        $logs = [
            ['user_id' => $superAdmin?->id, 'action' => 'login',          'model_type' => null,                    'model_id' => null, 'new_values' => ['role' => 'super_admin'],                                  'ip_address' => '127.0.0.1'],
            ['user_id' => $superAdmin?->id, 'action' => 'create_product', 'model_type' => 'App\\Models\\Product',  'model_id' => 1,    'new_values' => ['name' => 'iPhone 15 Pro 256GB', 'price' => 19999000],     'ip_address' => '127.0.0.1'],
            ['user_id' => $superAdmin?->id, 'action' => 'create_product', 'model_type' => 'App\\Models\\Product',  'model_id' => 2,    'new_values' => ['name' => 'Samsung Galaxy S24', 'price' => 17999000],      'ip_address' => '127.0.0.1'],
            ['user_id' => $admin?->id,      'action' => 'login',          'model_type' => null,                    'model_id' => null, 'new_values' => ['role' => 'admin'],                                        'ip_address' => '192.168.1.10'],
            ['user_id' => $admin?->id,      'action' => 'update_order',   'model_type' => 'App\\Models\\Order',    'model_id' => 1,    'old_values' => ['status' => 'processing'], 'new_values' => ['status' => 'delivered'], 'ip_address' => '192.168.1.10'],
            ['user_id' => $superAdmin?->id, 'action' => 'update_setting', 'model_type' => 'App\\Models\\SystemSetting', 'model_id' => 1, 'old_values' => ['value' => 'Admin App'], 'new_values' => ['value' => 'AdminPanel Pro'], 'ip_address' => '127.0.0.1'],
        ];

        foreach ($logs as $log) {
            AuditLog::create($log);
        }

        $this->command->info('✅ SettingsSeeder: ' . SystemSetting::count() . ' settings, ' . SupportTicket::count() . ' tickets, ' . AuditLog::count() . ' audit logs created.');
    }
}
