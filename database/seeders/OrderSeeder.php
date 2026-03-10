<?php
// database/seeders/OrderSeeder.php
namespace Database\Seeders;

use App\Models\Customer;
use App\Models\InventoryLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $customers = Customer::all()->keyBy('email');
        $products  = Product::all()->keyBy('sku');

        $orders = [
            // ── Order 1: Ahmad - Delivered ────────────────────────────
            [
                'order_number'    => 'ORD-2025-0001',
                'customer_email'  => 'ahmad@gmail.com',
                'status'          => 'delivered',
                'payment_status'  => 'paid',
                'payment_method'  => 'transfer_bank',
                'shipping_amount' => 25000,
                'tax_rate'        => 0.10,
                'delivered_at'    => now()->subDays(40),
                'items' => [
                    ['sku' => 'IPH15P-256-NT', 'qty' => 1],
                ],
                'shipping_address' => [
                    'name'        => 'Ahmad Fauzi',
                    'address'     => 'Jl. Kemang Raya No.10',
                    'city'        => 'Jakarta Selatan',
                    'province'    => 'DKI Jakarta',
                    'postal_code' => '12730',
                    'phone'       => '0812-1111111',
                ],
            ],
            // ── Order 2: Ahmad - Delivered ────────────────────────────
            [
                'order_number'    => 'ORD-2025-0002',
                'customer_email'  => 'ahmad@gmail.com',
                'status'          => 'delivered',
                'payment_status'  => 'paid',
                'payment_method'  => 'credit_card',
                'shipping_amount' => 15000,
                'tax_rate'        => 0.10,
                'delivered_at'    => now()->subDays(32),
                'items' => [
                    ['sku' => 'SONY-WF1XM5-BLK', 'qty' => 1],
                ],
                'shipping_address' => [
                    'name'        => 'Ahmad Fauzi',
                    'address'     => 'Jl. Kemang Raya No.10',
                    'city'        => 'Jakarta Selatan',
                    'province'    => 'DKI Jakarta',
                    'postal_code' => '12730',
                    'phone'       => '0812-1111111',
                ],
            ],
            // ── Order 3: Budi - Delivered ─────────────────────────────
            [
                'order_number'    => 'ORD-2025-0003',
                'customer_email'  => 'budi@gmail.com',
                'status'          => 'delivered',
                'payment_status'  => 'paid',
                'payment_method'  => 'qris',
                'shipping_amount' => 20000,
                'tax_rate'        => 0.10,
                'delivered_at'    => now()->subDays(25),
                'items' => [
                    ['sku' => 'NIKE-AM270-BLK-42', 'qty' => 1],
                ],
                'shipping_address' => [
                    'name'        => 'Budi Santoso',
                    'address'     => 'Jl. Dago No.55',
                    'city'        => 'Bandung',
                    'province'    => 'Jawa Barat',
                    'postal_code' => '40135',
                    'phone'       => '0813-2222222',
                ],
            ],
            // ── Order 4: Cindy - Delivered ────────────────────────────
            [
                'order_number'    => 'ORD-2025-0004',
                'customer_email'  => 'cindy@gmail.com',
                'status'          => 'delivered',
                'payment_status'  => 'paid',
                'payment_method'  => 'transfer_bank',
                'shipping_amount' => 10000,
                'tax_rate'        => 0.10,
                'delivered_at'    => now()->subDays(20),
                'items' => [
                    ['sku' => 'ON-GSWHEY-2LB-DC', 'qty' => 2],
                ],
                'shipping_address' => [
                    'name'        => 'Cindy Permata',
                    'address'     => 'Jl. Darmo No.22',
                    'city'        => 'Surabaya',
                    'province'    => 'Jawa Timur',
                    'postal_code' => '60241',
                    'phone'       => '0814-3333333',
                ],
            ],
            // ── Order 5: Dedi - Shipped ───────────────────────────────
            [
                'order_number'    => 'ORD-2025-0005',
                'customer_email'  => 'dedi@gmail.com',
                'status'          => 'shipped',
                'payment_status'  => 'paid',
                'payment_method'  => 'credit_card',
                'shipping_amount' => 30000,
                'tax_rate'        => 0.10,
                'items' => [
                    ['sku' => 'MBA-M3-13-256', 'qty' => 1],
                ],
                'shipping_address' => [
                    'name'        => 'Dedi Kurniawan',
                    'address'     => 'Jl. Imam Bonjol No.7',
                    'city'        => 'Medan',
                    'province'    => 'Sumatera Utara',
                    'postal_code' => '20112',
                    'phone'       => '0815-4444444',
                ],
            ],
            // ── Order 6: Dedi - Processing ────────────────────────────
            [
                'order_number'    => 'ORD-2025-0006',
                'customer_email'  => 'dedi@gmail.com',
                'status'          => 'processing',
                'payment_status'  => 'paid',
                'payment_method'  => 'transfer_bank',
                'shipping_amount' => 25000,
                'tax_rate'        => 0.10,
                'items' => [
                    ['sku' => 'ASUS-VB14-OLED-I5', 'qty' => 1],
                    ['sku' => 'SONY-WF1XM5-BLK',   'qty' => 1],
                ],
                'shipping_address' => [
                    'name'        => 'Dedi Kurniawan',
                    'address'     => 'Jl. Imam Bonjol No.7',
                    'city'        => 'Medan',
                    'province'    => 'Sumatera Utara',
                    'postal_code' => '20112',
                    'phone'       => '0815-4444444',
                ],
            ],
            // ── Order 7: Eka - Pending ────────────────────────────────
            [
                'order_number'    => 'ORD-2025-0007',
                'customer_email'  => 'eka@gmail.com',
                'status'          => 'pending',
                'payment_status'  => 'unpaid',
                'payment_method'  => 'qris',
                'shipping_amount' => 20000,
                'tax_rate'        => 0.10,
                'items' => [
                    ['sku' => 'SGW6-CLS-47-BLK', 'qty' => 1],
                ],
                'shipping_address' => [
                    'name'        => 'Eka Wulandari',
                    'address'     => 'Jl. Malioboro No.100',
                    'city'        => 'Yogyakarta',
                    'province'    => 'DI Yogyakarta',
                    'postal_code' => '55271',
                    'phone'       => '0816-5555555',
                ],
            ],
            // ── Order 8: Fajar - Processing ───────────────────────────
            [
                'order_number'    => 'ORD-2025-0008',
                'customer_email'  => 'fajar@gmail.com',
                'status'          => 'processing',
                'payment_status'  => 'paid',
                'payment_method'  => 'gopay',
                'shipping_amount' => 8000,
                'tax_rate'        => 0.10,
                'items' => [
                    ['sku' => 'KPS-CC30-PREM', 'qty' => 3],
                ],
                'shipping_address' => [
                    'name'        => 'Fajar Nugroho',
                    'address'     => 'Jl. Pemuda No.30',
                    'city'        => 'Semarang',
                    'province'    => 'Jawa Tengah',
                    'postal_code' => '50132',
                    'phone'       => '0817-6666666',
                ],
            ],
            // ── Order 9: Gita - Delivered ─────────────────────────────
            [
                'order_number'    => 'ORD-2025-0009',
                'customer_email'  => 'gita@gmail.com',
                'status'          => 'delivered',
                'payment_status'  => 'paid',
                'payment_method'  => 'transfer_bank',
                'shipping_amount' => 15000,
                'tax_rate'        => 0.10,
                'delivered_at'    => now()->subDays(5),
                'items' => [
                    ['sku' => 'SGS24U-512',    'qty' => 1],
                    ['sku' => 'KBT-PARANG-PREM', 'qty' => 2],
                ],
                'shipping_address' => [
                    'name'        => 'Gita Puspita',
                    'address'     => 'Jl. Sudirman No.5',
                    'city'        => 'Makassar',
                    'province'    => 'Sulawesi Selatan',
                    'postal_code' => '90111',
                    'phone'       => '0818-7777777',
                ],
            ],
            // ── Order 10: Hendra - Pending ────────────────────────────
            [
                'order_number'    => 'ORD-2025-0010',
                'customer_email'  => 'hendra@gmail.com',
                'status'          => 'pending',
                'payment_status'  => 'unpaid',
                'payment_method'  => 'credit_card',
                'shipping_amount' => 25000,
                'tax_rate'        => 0.10,
                'items' => [
                    ['sku' => 'IPH15P-256-NT',  'qty' => 1],
                    ['sku' => 'NIKE-AM270-BLK-42', 'qty' => 1],
                ],
                'shipping_address' => [
                    'name'        => 'Hendra Wijaya',
                    'address'     => 'Jl. Diponegoro No.15',
                    'city'        => 'Denpasar',
                    'province'    => 'Bali',
                    'postal_code' => '80112',
                    'phone'       => '0819-8888888',
                ],
            ],
        ];

        foreach ($orders as $orderData) {
            // Skip jika sudah ada
            if (Order::where('order_number', $orderData['order_number'])->exists()) {
                continue;
            }

            $customer = $customers->get($orderData['customer_email']);
            if (!$customer) continue;

            // Hitung subtotal dari items
            $subtotal = 0;
            $itemRows = [];
            foreach ($orderData['items'] as $item) {
                $product = $products->get($item['sku']);
                if (!$product) continue;
                $lineTotal = $product->price * $item['qty'];
                $subtotal += $lineTotal;
                $itemRows[] = [
                    'product'    => $product,
                    'qty'        => $item['qty'],
                    'unit_price' => $product->price,
                    'total'      => $lineTotal,
                ];
            }

            $taxAmount   = round($subtotal * $orderData['tax_rate']);
            $totalAmount = $subtotal + $orderData['shipping_amount'] + $taxAmount;

            $order = Order::create([
                'order_number'     => $orderData['order_number'],
                'customer_id'      => $customer->id,
                'status'           => $orderData['status'],
                'payment_status'   => $orderData['payment_status'],
                'payment_method'   => $orderData['payment_method'],
                'subtotal'         => $subtotal,
                'discount_amount'  => 0,
                'shipping_amount'  => $orderData['shipping_amount'],
                'tax_amount'       => $taxAmount,
                'total_amount'     => $totalAmount,
                'shipping_address' => $orderData['shipping_address'],
                'shipped_at'       => in_array($orderData['status'], ['shipped', 'delivered']) ? now()->subDays(3) : null,
                'delivered_at'     => $orderData['delivered_at'] ?? null,
            ]);

            // Order items & update stok
            foreach ($itemRows as $row) {
                OrderItem::create([
                    'order_id'    => $order->id,
                    'product_id'  => $row['product']->id,
                    'product_name' => $row['product']->name,
                    'product_sku'  => $row['product']->sku,
                    'quantity'     => $row['qty'],
                    'unit_price'   => $row['unit_price'],
                    'discount_amount' => 0,
                    'total_price'  => $row['total'],
                ]);

                // Kurangi stok
                $before = $row['product']->stock;
                $row['product']->decrement('stock', $row['qty']);
                InventoryLog::create([
                    'product_id'      => $row['product']->id,
                    'type'            => 'out',
                    'quantity_before' => $before,
                    'quantity_change' => -$row['qty'],
                    'quantity_after'  => $before - $row['qty'],
                    'reference_type'  => 'order',
                    'reference_id'    => $order->id,
                    'notes'           => 'Order ' . $order->order_number,
                ]);
            }

            // Update customer stats
            $customer->increment('order_count');
            $customer->increment('total_spent', $totalAmount);

            // Buat transaksi untuk order yang sudah paid
            if ($orderData['payment_status'] === 'paid') {
                Transaction::create([
                    'transaction_number' => 'TRX-' . str_replace('ORD-', '', $order->order_number),
                    'type'               => 'income',
                    'category'           => 'penjualan',
                    'amount'             => $totalAmount,
                    'description'        => 'Pembayaran ' . $order->order_number,
                    'order_id'           => $order->id,
                    'created_by'         => 1,
                    'transaction_date'   => now()->subDays(rand(1, 30))->toDateString(),
                ]);
            }
        }

        // Tambah beberapa transaksi expense
        $expenses = [
            ['category' => 'operasional', 'amount' => 500000,  'desc' => 'Biaya pengiriman bulanan'],
            ['category' => 'gaji',        'amount' => 8000000, 'desc' => 'Gaji karyawan'],
            ['category' => 'marketing',   'amount' => 2000000, 'desc' => 'Iklan digital'],
            ['category' => 'utilitas',    'amount' => 350000,  'desc' => 'Tagihan listrik & internet'],
        ];

        foreach ($expenses as $i => $exp) {
            Transaction::firstOrCreate(
                ['transaction_number' => 'TRX-EXP-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT)],
                [
                    'type'             => 'expense',
                    'category'         => $exp['category'],
                    'amount'           => $exp['amount'],
                    'description'      => $exp['desc'],
                    'created_by'       => 1,
                    'transaction_date' => now()->subDays(rand(1, 15))->toDateString(),
                ]
            );
        }

        $this->command->info('✅ OrderSeeder: ' . Order::count() . ' orders & ' . Transaction::count() . ' transactions created.');
    }
}
