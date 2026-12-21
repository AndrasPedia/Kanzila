<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function signInAsDashboardAdmin(): User
{
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    test()->actingAs($admin);

    return $admin;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function dashboardOrder(array $attributes = []): Order
{
    return Order::forceCreate(array_merge([
        'user_id' => User::factory()->create()->id,
        'order_number' => 'INV-'.Str::upper(Str::random(10)),
        'status' => OrderStatus::Pending->value,
        'total_amount' => 10000,
        'recipient_name' => 'Penerima Tes',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Contoh No. 1',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
    ], $attributes));
}

test('the admin dashboard shows the four summary cards and the panels', function () {
    signInAsDashboardAdmin();

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Pendapatan hari ini')
        ->assertSee('Pesanan baru')
        ->assertSee('Pelanggan baru')
        ->assertSee('Produk terjual')
        ->assertSee('Penjualan 7 hari terakhir')
        ->assertSee('Produk terlaris')
        ->assertSee('Pesanan terbaru')
        ->assertSee('Stok menipis');
});

test('today revenue and new orders ignore cancelled orders', function () {
    signInAsDashboardAdmin();

    dashboardOrder(['status' => OrderStatus::Completed->value, 'total_amount' => 100000]);
    dashboardOrder(['status' => OrderStatus::Pending->value, 'total_amount' => 50000]);
    dashboardOrder(['status' => OrderStatus::Cancelled->value, 'total_amount' => 900000]);

    $cards = Livewire::test('pages::admin.dashboard')->instance()->cards;

    expect($cards[0]['value'])->toBe(Rupiah::format(150000))
        ->and($cards[1]['value'])->toBe('2');
});

test('the cards compare today with yesterday', function () {
    signInAsDashboardAdmin();

    dashboardOrder([
        'status' => OrderStatus::Completed->value,
        'total_amount' => 100000,
        'created_at' => now()->subDay(),
    ]);
    dashboardOrder(['status' => OrderStatus::Pending->value, 'total_amount' => 150000]);

    $cards = Livewire::test('pages::admin.dashboard')->instance()->cards;

    expect($cards[0]['change'])->toBe('+50% dari kemarin')
        ->and($cards[0]['tone'])->toBe('up');
});

test('the weekly chart has seven bars and highlights the biggest day', function () {
    signInAsDashboardAdmin();

    dashboardOrder(['status' => OrderStatus::Pending->value, 'total_amount' => 80000]);
    dashboardOrder([
        'status' => OrderStatus::Pending->value,
        'total_amount' => 20000,
        'created_at' => now()->subDays(2),
    ]);

    $weekly = Livewire::test('pages::admin.dashboard')->instance()->weekly;

    expect($weekly)->toHaveCount(7)
        ->and($weekly[6]['total'])->toBe(80000)
        ->and($weekly[6]['top'])->toBeTrue()
        ->and($weekly[4]['total'])->toBe(20000)
        ->and($weekly[4]['top'])->toBeFalse();
});

test('best sellers ranks products by quantity sold and skips cancelled orders', function () {
    signInAsDashboardAdmin();

    $popular = Product::factory()->create(['name' => 'Tas Populer']);
    $quiet = Product::factory()->create(['name' => 'Dompet Sepi']);
    $cancelled = Product::factory()->create(['name' => 'Topi Batal']);

    $addItem = function (Order $order, Product $product, int $quantity): void {
        DB::table('order_items')->insert([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 10000,
            'quantity' => $quantity,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    };

    $order = dashboardOrder(['status' => OrderStatus::Completed->value]);
    $addItem($order, $popular, 5);
    $addItem($order, $quiet, 1);

    $cancelledOrder = dashboardOrder(['status' => OrderStatus::Cancelled->value]);
    $addItem($cancelledOrder, $cancelled, 50);

    $rows = Livewire::test('pages::admin.dashboard')->instance()->bestSellers;

    expect($rows)->toHaveCount(2)
        ->and($rows[0]['product']->name)->toBe('Tas Populer')
        ->and($rows[0]['sold'])->toBe(5)
        ->and($rows[1]['product']->name)->toBe('Dompet Sepi');
});

test('low stock lists products with the lowest stock first', function () {
    signInAsDashboardAdmin();

    Product::factory()->create(['name' => 'Stok Aman', 'stock' => 50]);
    Product::factory()->create(['name' => 'Stok Tipis', 'stock' => 3]);
    Product::factory()->create(['name' => 'Stok Habis', 'stock' => 0]);

    $names = Livewire::test('pages::admin.dashboard')->instance()->lowStock->pluck('name')->all();

    expect($names)->toBe(['Stok Habis', 'Stok Tipis']);
});

test('the dashboard shows friendly empty states', function () {
    signInAsDashboardAdmin();

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Belum ada penjualan.')
        ->assertSee('Belum ada pesanan.')
        ->assertSee('Semua stok masih aman.');
});
