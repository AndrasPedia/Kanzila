<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::firstOrNew(['email' => 'budi@example.com']);
        $customer->name = 'Budi Santoso';
        $customer->password = 'Budi#12345';
        $customer->email_verified_at = now();
        $customer->role = UserRole::User;
        $customer->save();

        // Enam produk pertama dari CatalogSeeder (urut berdasarkan id).
        $products = Product::orderBy('id')->take(6)->get()->values();

        // Format: [nomor, status, tanggal, [[indeks produk, jumlah], ...]]
        $orders = [
            ['INV-DEMO-001', OrderStatus::Completed, now()->subDays(40), [[0, 2], [1, 1]]],
            ['INV-DEMO-002', OrderStatus::Completed, now(), [[2, 1]]],
            ['INV-DEMO-003', OrderStatus::Shipped, now()->subDays(3), [[3, 1], [4, 2]]],
            ['INV-DEMO-004', OrderStatus::Processing, now()->subDays(2), [[5, 1]]],
            ['INV-DEMO-005', OrderStatus::Pending, now()->subDay(), [[0, 1]]],
            ['INV-DEMO-006', OrderStatus::Cancelled, now()->subDays(10), [[1, 3]]],
        ];

        foreach ($orders as [$number, $status, $date, $lines]) {
            if (Order::where('order_number', $number)->exists()) {
                continue;
            }

            $items = collect($lines)->map(fn ($line) => [$products[$line[0]], $line[1]]);

            $order = new Order([
                'order_number' => $number,
                'status' => $status,
                'total_amount' => $items->sum(fn ($item) => $item[0]->price * $item[1]),
                'recipient_name' => $customer->name,
                'phone' => '081234567890',
                'shipping_address' => 'Jl. Merdeka No. 10',
                'city' => 'Semarang',
                'province' => 'Jawa Tengah',
                'postal_code' => '50132',
            ]);
            $order->user()->associate($customer);
            $order->created_at = $date;
            $order->updated_at = $date;
            $order->save();

            foreach ($items as [$product, $quantity]) {
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $quantity,
                ]);
            }
        }
    }
}
