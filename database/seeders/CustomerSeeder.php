<?php
// database/seeders/CustomerSeeder.php
namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $user3 = User::where('email', 'ahmad@example.com')->first();
        $user4 = User::where('email', 'budi@example.com')->first();

        $customers = [
            [
                'user_id'     => $user3?->id,
                'name'        => 'Ahmad Fauzi',
                'email'       => 'ahmad@gmail.com',
                'phone'       => '0812-1111111',
                'address'     => 'Jl. Kemang Raya No.10',
                'city'        => 'Jakarta Selatan',
                'province'    => 'DKI Jakarta',
                'postal_code' => '12730',
                'gender'      => 'male',
                'is_active'   => true,
            ],
            [
                'user_id'     => $user4?->id,
                'name'        => 'Budi Santoso',
                'email'       => 'budi@gmail.com',
                'phone'       => '0813-2222222',
                'address'     => 'Jl. Dago No.55',
                'city'        => 'Bandung',
                'province'    => 'Jawa Barat',
                'postal_code' => '40135',
                'gender'      => 'male',
                'is_active'   => true,
            ],
            [
                'user_id'     => null,
                'name'        => 'Cindy Permata',
                'email'       => 'cindy@gmail.com',
                'phone'       => '0814-3333333',
                'address'     => 'Jl. Darmo No.22',
                'city'        => 'Surabaya',
                'province'    => 'Jawa Timur',
                'postal_code' => '60241',
                'gender'      => 'female',
                'is_active'   => true,
            ],
            [
                'user_id'     => null,
                'name'        => 'Dedi Kurniawan',
                'email'       => 'dedi@gmail.com',
                'phone'       => '0815-4444444',
                'address'     => 'Jl. Imam Bonjol No.7',
                'city'        => 'Medan',
                'province'    => 'Sumatera Utara',
                'postal_code' => '20112',
                'gender'      => 'male',
                'is_active'   => true,
            ],
            [
                'user_id'     => null,
                'name'        => 'Eka Wulandari',
                'email'       => 'eka@gmail.com',
                'phone'       => '0816-5555555',
                'address'     => 'Jl. Malioboro No.100',
                'city'        => 'Yogyakarta',
                'province'    => 'DI Yogyakarta',
                'postal_code' => '55271',
                'gender'      => 'female',
                'is_active'   => true,
            ],
            [
                'user_id'     => null,
                'name'        => 'Fajar Nugroho',
                'email'       => 'fajar@gmail.com',
                'phone'       => '0817-6666666',
                'address'     => 'Jl. Pemuda No.30',
                'city'        => 'Semarang',
                'province'    => 'Jawa Tengah',
                'postal_code' => '50132',
                'gender'      => 'male',
                'is_active'   => true,
            ],
            [
                'user_id'     => null,
                'name'        => 'Gita Puspita',
                'email'       => 'gita@gmail.com',
                'phone'       => '0818-7777777',
                'address'     => 'Jl. Sudirman No.5',
                'city'        => 'Makassar',
                'province'    => 'Sulawesi Selatan',
                'postal_code' => '90111',
                'gender'      => 'female',
                'is_active'   => true,
            ],
            [
                'user_id'     => null,
                'name'        => 'Hendra Wijaya',
                'email'       => 'hendra@gmail.com',
                'phone'       => '0819-8888888',
                'address'     => 'Jl. Diponegoro No.15',
                'city'        => 'Denpasar',
                'province'    => 'Bali',
                'postal_code' => '80112',
                'gender'      => 'male',
                'is_active'   => true,
            ],
        ];

        foreach ($customers as $data) {
            Customer::updateOrCreate(['email' => $data['email']], $data);
        }

        $this->command->info('✅ CustomerSeeder: ' . count($customers) . ' customers created.');
    }
}
