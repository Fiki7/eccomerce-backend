<?php
// database/seeders/PermissionSeeder.php
namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Permissions ───────────────────────────────────────────
        $permissions = [
            // Dashboard
            ['name' => 'dashboard.view',       'label' => 'Lihat Dashboard',          'group' => 'dashboard'],

            // Users
            ['name' => 'users.view',           'label' => 'Lihat Pengguna',            'group' => 'users'],
            ['name' => 'users.create',         'label' => 'Buat Pengguna',             'group' => 'users'],
            ['name' => 'users.update',         'label' => 'Edit Pengguna',             'group' => 'users'],
            ['name' => 'users.delete',         'label' => 'Hapus Pengguna',            'group' => 'users'],

            // Products
            ['name' => 'products.view',        'label' => 'Lihat Produk',              'group' => 'products'],
            ['name' => 'products.create',      'label' => 'Buat Produk',               'group' => 'products'],
            ['name' => 'products.update',      'label' => 'Edit Produk',               'group' => 'products'],
            ['name' => 'products.delete',      'label' => 'Hapus Produk',              'group' => 'products'],

            // Categories
            ['name' => 'categories.view',      'label' => 'Lihat Kategori',            'group' => 'products'],
            ['name' => 'categories.create',    'label' => 'Buat Kategori',             'group' => 'products'],
            ['name' => 'categories.update',    'label' => 'Edit Kategori',             'group' => 'products'],
            ['name' => 'categories.delete',    'label' => 'Hapus Kategori',            'group' => 'products'],

            // Inventory
            ['name' => 'inventory.view',       'label' => 'Lihat Inventori',           'group' => 'inventory'],
            ['name' => 'inventory.update',     'label' => 'Edit Stok',                 'group' => 'inventory'],

            // Orders
            ['name' => 'orders.view',          'label' => 'Lihat Pesanan',             'group' => 'orders'],
            ['name' => 'orders.create',        'label' => 'Buat Pesanan',              'group' => 'orders'],
            ['name' => 'orders.update',        'label' => 'Edit Pesanan',              'group' => 'orders'],
            ['name' => 'orders.delete',        'label' => 'Hapus Pesanan',             'group' => 'orders'],

            // Customers
            ['name' => 'customers.view',       'label' => 'Lihat Pelanggan',           'group' => 'customers'],
            ['name' => 'customers.create',     'label' => 'Buat Pelanggan',            'group' => 'customers'],
            ['name' => 'customers.update',     'label' => 'Edit Pelanggan',            'group' => 'customers'],
            ['name' => 'customers.delete',     'label' => 'Hapus Pelanggan',           'group' => 'customers'],

            // Finance
            ['name' => 'finance.view',         'label' => 'Lihat Keuangan',            'group' => 'finance'],
            ['name' => 'finance.create',       'label' => 'Buat Transaksi',            'group' => 'finance'],
            ['name' => 'finance.update',       'label' => 'Edit Transaksi',            'group' => 'finance'],
            ['name' => 'finance.delete',       'label' => 'Hapus Transaksi',           'group' => 'finance'],

            // Reports
            ['name' => 'reports.view',         'label' => 'Lihat Laporan',             'group' => 'reports'],
            ['name' => 'reports.export',       'label' => 'Export Laporan',            'group' => 'reports'],

            // Support
            ['name' => 'support.view',         'label' => 'Lihat Tiket',               'group' => 'support'],
            ['name' => 'support.reply',        'label' => 'Balas Tiket',               'group' => 'support'],
            ['name' => 'support.close',        'label' => 'Tutup Tiket',               'group' => 'support'],

            // Audit
            ['name' => 'audit.view',           'label' => 'Lihat Log Audit',           'group' => 'system'],

            // Settings
            ['name' => 'settings.view',        'label' => 'Lihat Pengaturan',          'group' => 'system'],
            ['name' => 'settings.update',      'label' => 'Edit Pengaturan',           'group' => 'system'],

            // Roles
            ['name' => 'roles.view',           'label' => 'Lihat Role',                'group' => 'system'],
            ['name' => 'roles.create',         'label' => 'Buat Role',                 'group' => 'system'],
            ['name' => 'roles.update',         'label' => 'Edit Role',                 'group' => 'system'],
            ['name' => 'roles.delete',         'label' => 'Hapus Role',                'group' => 'system'],

            // Notifications
            ['name' => 'notifications.view',   'label' => 'Lihat Notifikasi',          'group' => 'system'],
            ['name' => 'notifications.send',   'label' => 'Kirim Notifikasi',          'group' => 'system'],
        ];

        foreach ($permissions as $perm) {
            Permission::updateOrCreate(['name' => $perm['name']], $perm);
        }

        // ── 2. Roles ──────────────────────────────────────────────────
        $roles = [
            ['name' => 'super_admin', 'label' => 'Super Administrator', 'description' => 'Akses penuh ke seluruh sistem',                         'is_system' => true],
            ['name' => 'admin',       'label' => 'Administrator',        'description' => 'Akses ke sebagian besar fitur kecuali pengaturan sistem', 'is_system' => true],
            ['name' => 'user',        'label' => 'Pengguna',             'description' => 'Akses terbatas hanya untuk melihat data',                'is_system' => true],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }

        // ── 3. Role Permissions ───────────────────────────────────────
        $superAdmin = Role::where('name', 'super_admin')->first();
        $admin      = Role::where('name', 'admin')->first();
        $user       = Role::where('name', 'user')->first();

        // Super Admin → semua permission
        $allPermIds = Permission::pluck('id');
        foreach ($allPermIds as $permId) {
            RolePermission::firstOrCreate([
                'role_id'       => $superAdmin->id,
                'permission_id' => $permId,
            ]);
        }

        // Admin → semua kecuali settings, roles, audit
        $adminPerms = Permission::whereNotIn('group', ['system'])
            ->orWhere(function ($q) {
                $q->where('group', 'system')
                  ->whereIn('name', ['audit.view', 'notifications.view', 'notifications.send']);
            })
            ->pluck('id');

        foreach ($adminPerms as $permId) {
            RolePermission::firstOrCreate([
                'role_id'       => $admin->id,
                'permission_id' => $permId,
            ]);
        }

        // User → hanya view
        $userPerms = Permission::whereIn('name', [
            'dashboard.view',
            'products.view',
            'categories.view',
            'orders.view',
            'customers.view',
            'support.view',
            'notifications.view',
        ])->pluck('id');

        foreach ($userPerms as $permId) {
            RolePermission::firstOrCreate([
                'role_id'       => $user->id,
                'permission_id' => $permId,
            ]);
        }

        $this->command->info('✅ PermissionSeeder: ' . Permission::count() . ' permissions, ' . Role::count() . ' roles created.');
    }
}
