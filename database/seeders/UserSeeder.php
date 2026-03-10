<?php
// database/seeders/UserSeeder.php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name'              => 'Super Administrator',
                'email'             => 'superadmin@adminpanel.com',
                'password'          => Hash::make('password123'),
                'role'              => 'super_admin',
                'is_active'         => true,
                'email_verified_at' => now(),
                'phone'             => '081200000001',
            ],
            [
                'name'              => 'Administrator',
                'email'             => 'admin@adminpanel.com',
                'password'          => Hash::make('password'),
                'role'              => 'admin',
                'is_active'         => true,
                'email_verified_at' => now(),
                'phone'             => '081200000002',
            ],
            [
                'name'              => 'Regular User',
                'email'             => 'user@adminpanel.com',
                'password'          => Hash::make('password'),
                'role'              => 'user',
                'is_active'         => true,
                'email_verified_at' => now(),
                'phone'             => '081200000003',
            ],
            [
                'name'              => 'Budi Santoso',
                'email'             => 'budi@example.com',
                'password'          => Hash::make('password'),
                'role'              => 'user',
                'is_active'         => true,
                'email_verified_at' => now(),
                'phone'             => '081300000001',
            ],
            [
                'name'              => 'Siti Rahayu',
                'email'             => 'siti@example.com',
                'password'          => Hash::make('password'),
                'role'              => 'admin',
                'is_active'         => true,
                'email_verified_at' => now(),
                'phone'             => '081400000001',
            ],
            [
                'name'              => 'Ahmad Fauzi',
                'email'             => 'ahmad@example.com',
                'password'          => Hash::make('password'),
                'role'              => 'user',
                'is_active'         => true,
                'email_verified_at' => now(),
                'phone'             => '081500000001',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(['email' => $user['email']], $user);
        }

        $this->command->info('✅ UserSeeder: ' . count($users) . ' users created.');
    }
}
