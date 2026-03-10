<?php
// database/seeders/SupplierSeeder.php
namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'name'           => 'PT Maju Bersama',
                'email'          => 'supplier@majubersama.com',
                'phone'          => '021-5551234',
                'address'        => 'Jl. Industri No.1, Jakarta Utara, DKI Jakarta 14310',
                'contact_person' => 'Hendra Wijaya',
                'is_active'      => true,
            ],
            [
                'name'           => 'CV Sumber Jaya',
                'email'          => 'info@sumberjaya.co.id',
                'phone'          => '0812-3456789',
                'address'        => 'Jl. Raya Bogor Km 10, Depok, Jawa Barat 16951',
                'contact_person' => 'Dewi Kusuma',
                'is_active'      => true,
            ],
            [
                'name'           => 'UD Kencana Abadi',
                'email'          => 'kencana@abadi.com',
                'phone'          => '031-7778888',
                'address'        => 'Jl. Pemuda No.45, Surabaya, Jawa Timur 60271',
                'contact_person' => 'Rizky Pratama',
                'is_active'      => true,
            ],
            [
                'name'           => 'PT Global Tech Indonesia',
                'email'          => 'global@tech.id',
                'phone'          => '021-9990000',
                'address'        => 'Jl. TB Simatupang No.100, Jakarta Selatan 12560',
                'contact_person' => 'Sarah Amelia',
                'is_active'      => true,
            ],
            [
                'name'           => 'CV Fashion Nusantara',
                'email'          => 'fashion@nusantara.co.id',
                'phone'          => '022-4445555',
                'address'        => 'Jl. Cihampelas No.88, Bandung, Jawa Barat 40131',
                'contact_person' => 'Rina Susanti',
                'is_active'      => true,
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(
                ['email' => $supplier['email']],
                $supplier
            );
        }

        $this->command->info('✅ SupplierSeeder: ' . count($suppliers) . ' suppliers created.');
    }
}
