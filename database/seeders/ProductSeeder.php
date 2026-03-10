<?php
// database/seeders/ProductSeeder.php
namespace Database\Seeders;

use App\Models\Category;
use App\Models\InventoryLog;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $admin      = User::where('role', 'super_admin')->first();
        $smartphone = Category::where('slug', 'smartphone')->first();
        $laptop     = Category::where('slug', 'laptop-komputer')->first();
        $audio      = Category::where('slug', 'audio-headset')->first();
        $smartwatch = Category::where('slug', 'smartwatch')->first();
        $kaos       = Category::where('slug', 'kaos-pria')->first();
        $kemeja     = Category::where('slug', 'kemeja')->first();
        $suplemen   = Category::where('slug', 'suplemen')->first();
        $sepatu     = Category::where('slug', 'sepatu-olahraga')->first();

        $techSupplier    = Supplier::where('name', 'PT Global Tech Indonesia')->first();
        $fashionSupplier = Supplier::where('name', 'CV Fashion Nusantara')->first();
        $generalSupplier = Supplier::where('name', 'PT Maju Bersama')->first();

        $products = [
            [
                'name'          => 'iPhone 15 Pro 256GB',
                'description'   => 'iPhone 15 Pro dengan chip A17 Pro, kamera 48MP, dan layar Super Retina XDR 6.1 inci. Tersedia dalam warna Natural Titanium.',
                'sku'           => 'IPH15P-256-NT',
                'price'         => 19999000,
                'compare_price' => 21999000,
                'cost_price'    => 17000000,
                'stock'         => 25,
                'min_stock'     => 5,
                'weight'        => 187,
                'category_id'   => $smartphone?->id,
                'supplier_id'   => $techSupplier?->id,
                'status'        => 'active',
                'is_featured'   => true,
            ],
            [
                'name'          => 'Samsung Galaxy S24 Ultra 512GB',
                'description'   => 'Samsung Galaxy S24 Ultra dengan S-Pen, kamera 200MP, dan prosesor Snapdragon 8 Gen 3.',
                'sku'           => 'SGS24U-512',
                'price'         => 17999000,
                'compare_price' => 19999000,
                'cost_price'    => 15000000,
                'stock'         => 40,
                'min_stock'     => 5,
                'weight'        => 232,
                'category_id'   => $smartphone?->id,
                'supplier_id'   => $techSupplier?->id,
                'status'        => 'active',
                'is_featured'   => true,
            ],
            [
                'name'          => 'MacBook Air M3 13" 8GB/256GB',
                'description'   => 'MacBook Air dengan chip Apple M3, layar Liquid Retina 13.6 inci, baterai hingga 18 jam.',
                'sku'           => 'MBA-M3-13-256',
                'price'         => 18999000,
                'compare_price' => 20500000,
                'cost_price'    => 16000000,
                'stock'         => 10,
                'min_stock'     => 3,
                'weight'        => 1240,
                'category_id'   => $laptop?->id,
                'supplier_id'   => $techSupplier?->id,
                'status'        => 'active',
                'is_featured'   => true,
            ],
            [
                'name'          => 'ASUS VivoBook 14 OLED Intel i5',
                'description'   => 'Laptop ASUS VivoBook 14 dengan layar OLED 2.8K, Intel Core i5-13500H, RAM 16GB, SSD 512GB.',
                'sku'           => 'ASUS-VB14-OLED-I5',
                'price'         => 9999000,
                'compare_price' => 11499000,
                'cost_price'    => 8200000,
                'stock'         => 20,
                'min_stock'     => 5,
                'weight'        => 1500,
                'category_id'   => $laptop?->id,
                'supplier_id'   => $techSupplier?->id,
                'status'        => 'active',
                'is_featured'   => false,
            ],
            [
                'name'          => 'Sony WF-1000XM5 True Wireless',
                'description'   => 'Earbuds Sony dengan Active Noise Cancellation terbaik, chip QN2e, baterai 36 jam.',
                'sku'           => 'SONY-WF1XM5-BLK',
                'price'         => 3499000,
                'compare_price' => 4200000,
                'cost_price'    => 2500000,
                'stock'         => 35,
                'min_stock'     => 8,
                'weight'        => 56,
                'category_id'   => $audio?->id,
                'supplier_id'   => $techSupplier?->id,
                'status'        => 'active',
                'is_featured'   => false,
            ],
            [
                'name'          => 'Samsung Galaxy Watch6 Classic 47mm',
                'description'   => 'Smartwatch Samsung dengan rotating bezel, monitor kesehatan lengkap, baterai 40 jam.',
                'sku'           => 'SGW6-CLS-47-BLK',
                'price'         => 4999000,
                'compare_price' => 5800000,
                'cost_price'    => 3800000,
                'stock'         => 18,
                'min_stock'     => 5,
                'weight'        => 59,
                'category_id'   => $smartwatch?->id,
                'supplier_id'   => $techSupplier?->id,
                'status'        => 'active',
                'is_featured'   => false,
            ],
            [
                'name'          => 'Kaos Polos Cotton Combed 30s Premium',
                'description'   => 'Kaos polos pria bahan cotton combed 30s premium, nyaman dipakai seharian. Tersedia berbagai warna.',
                'sku'           => 'KPS-CC30-PREM',
                'price'         => 89000,
                'compare_price' => 120000,
                'cost_price'    => 45000,
                'stock'         => 200,
                'min_stock'     => 30,
                'weight'        => 180,
                'category_id'   => $kaos?->id,
                'supplier_id'   => $fashionSupplier?->id,
                'status'        => 'active',
                'is_featured'   => false,
            ],
            [
                'name'          => 'Kemeja Batik Tulis Premium Pria',
                'description'   => 'Kemeja batik tulis motif parang, bahan katun halus, cocok untuk acara formal maupun casual.',
                'sku'           => 'KBT-PARANG-PREM',
                'price'         => 349000,
                'compare_price' => 450000,
                'cost_price'    => 200000,
                'stock'         => 80,
                'min_stock'     => 15,
                'weight'        => 250,
                'category_id'   => $kemeja?->id,
                'supplier_id'   => $fashionSupplier?->id,
                'status'        => 'active',
                'is_featured'   => false,
            ],
            [
                'name'          => 'Optimum Nutrition Gold Standard Whey 2lb',
                'description'   => 'Whey protein terlaris dunia, 24g protein per serving, rendah lemak dan karbohidrat.',
                'sku'           => 'ON-GSWHEY-2LB-DC',
                'price'         => 459000,
                'compare_price' => 550000,
                'cost_price'    => 300000,
                'stock'         => 60,
                'min_stock'     => 10,
                'weight'        => 908,
                'category_id'   => $suplemen?->id,
                'supplier_id'   => $generalSupplier?->id,
                'status'        => 'active',
                'is_featured'   => true,
            ],
            [
                'name'          => 'Nike Air Max 270 React Running',
                'description'   => 'Sepatu lari Nike Air Max 270 dengan bantalan udara besar untuk kenyamanan maksimal.',
                'sku'           => 'NIKE-AM270-BLK-42',
                'price'         => 1499000,
                'compare_price' => 1899000,
                'cost_price'    => 900000,
                'stock'         => 45,
                'min_stock'     => 8,
                'weight'        => 310,
                'category_id'   => $sepatu?->id,
                'supplier_id'   => $generalSupplier?->id,
                'status'        => 'active',
                'is_featured'   => true,
            ],
        ];

        foreach ($products as $data) {
            $slug = Str::slug($data['name']) . '-' . Str::random(5);
            $product = Product::updateOrCreate(
                ['sku' => $data['sku']],
                array_merge($data, [
                    'slug'       => $slug,
                    'created_by' => $admin?->id,
                ])
            );

            // Inventory log stok awal
            if ($product->wasRecentlyCreated) {
                InventoryLog::create([
                    'product_id'      => $product->id,
                    'type'            => 'in',
                    'quantity_before' => 0,
                    'quantity_change' => $product->stock,
                    'quantity_after'  => $product->stock,
                    'notes'           => 'Stok awal',
                    'created_by'      => $admin?->id,
                ]);
            }
        }

        $this->command->info('✅ ProductSeeder: ' . count($products) . ' products created.');
    }
}
