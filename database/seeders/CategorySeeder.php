<?php
// database/seeders/CategorySeeder.php
namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Parent categories
        $parents = [
            ['name' => 'Elektronik',          'sort_order' => 1],
            ['name' => 'Pakaian',              'sort_order' => 2],
            ['name' => 'Makanan & Minuman',    'sort_order' => 3],
            ['name' => 'Kesehatan',            'sort_order' => 4],
            ['name' => 'Olahraga',             'sort_order' => 5],
            ['name' => 'Rumah & Taman',        'sort_order' => 6],
            ['name' => 'Otomotif',             'sort_order' => 7],
        ];

        foreach ($parents as $data) {
            Category::updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'name'       => $data['name'],
                    'slug'       => Str::slug($data['name']),
                    'is_active'  => true,
                    'sort_order' => $data['sort_order'],
                ]
            );
        }

        // Sub-categories
        $elektronik = Category::where('slug', 'elektronik')->first();
        $pakaian    = Category::where('slug', 'pakaian')->first();
        $kesehatan  = Category::where('slug', 'kesehatan')->first();
        $olahraga   = Category::where('slug', 'olahraga')->first();

        $children = [
            ['name' => 'Smartphone',        'parent' => $elektronik, 'sort_order' => 1],
            ['name' => 'Laptop & Komputer', 'parent' => $elektronik, 'sort_order' => 2],
            ['name' => 'Audio & Headset',   'parent' => $elektronik, 'sort_order' => 3],
            ['name' => 'Smartwatch',        'parent' => $elektronik, 'sort_order' => 4],
            ['name' => 'Kamera',            'parent' => $elektronik, 'sort_order' => 5],
            ['name' => 'Kaos Pria',         'parent' => $pakaian,    'sort_order' => 1],
            ['name' => 'Kemeja',            'parent' => $pakaian,    'sort_order' => 2],
            ['name' => 'Dress Wanita',      'parent' => $pakaian,    'sort_order' => 3],
            ['name' => 'Suplemen',          'parent' => $kesehatan,  'sort_order' => 1],
            ['name' => 'Vitamin',           'parent' => $kesehatan,  'sort_order' => 2],
            ['name' => 'Sepatu Olahraga',   'parent' => $olahraga,   'sort_order' => 1],
            ['name' => 'Perlengkapan Gym',  'parent' => $olahraga,   'sort_order' => 2],
        ];

        foreach ($children as $data) {
            if (!$data['parent']) continue;
            Category::updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'name'       => $data['name'],
                    'slug'       => Str::slug($data['name']),
                    'parent_id'  => $data['parent']->id,
                    'is_active'  => true,
                    'sort_order' => $data['sort_order'],
                ]
            );
        }

        $this->command->info('✅ CategorySeeder: ' . Category::count() . ' categories created.');
    }
}
