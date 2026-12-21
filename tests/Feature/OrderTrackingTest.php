<?php

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $attributes
 */
function trackingOrder(User $user, array $attributes = []): Order
{
    return Order::forceCreate(array_merge([
        'user_id' => $user->id,
        'order_number' => 'INV-'.Str::upper(Str::random(10)),
        'status' => OrderStatus::Pending->value,
        'total_amount' => 75000,
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
    ], $attributes));
}

test('placing an order records the first history entry', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['stock' => 10, 'price' => 20000]);

    app(CartService::class)->add($user, $product, 1);

    $order = app(PlaceOrder::class)->handle($user, [
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ]);

    $histories = $order->statusHistories;

    expect($histories)->toHaveCount(1)
        ->and($histories[0]->status)->toBe(OrderStatus::Pending)
        ->and($histories[0]->note)->toBe('Pesanan dibuat');
});

test('every status change is recorded, newest first', function () {
    $order = trackingOrder(User::factory()->create());

    $action = app(UpdateOrderStatus::class);
    $action->handle($order, OrderStatus::Processing);
    $action->handle($order, OrderStatus::Shipped);

    $histories = $order->fresh()->statusHistories;

    expect($histories)->toHaveCount(2)
        ->and($histories[0]->status)->toBe(OrderStatus::Shipped)
        ->and($histories[0]->note)->toBe('Pesanan dikirim')
        ->and($histories[1]->status)->toBe(OrderStatus::Processing);
});

test('a refused transition records nothing', function () {
    $order = trackingOrder(User::factory()->create());

    expect(fn () => app(UpdateOrderStatus::class)->handle($order, OrderStatus::Completed))
        ->toThrow(InvalidArgumentException::class);

    expect($order->fresh()->statusHistories)->toHaveCount(0);
});

test('the customer can confirm a shipped order as received', function () {
    $user = User::factory()->create();
    $order = trackingOrder($user, ['status' => OrderStatus::Shipped->value]);

    $this->actingAs($user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])->call('confirmReceived');

    $fresh = $order->fresh();

    expect($fresh->status)->toBe(OrderStatus::Completed)
        ->and($fresh->statusHistories[0]->note)->toBe('Pesanan diterima oleh pelanggan');
});

test('confirming receipt is refused unless the order is shipped', function () {
    $user = User::factory()->create();
    $order = trackingOrder($user, ['status' => OrderStatus::Pending->value]);

    $this->actingAs($user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])->call('confirmReceived');

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->fresh()->statusHistories)->toHaveCount(0);
});

test('another customer cannot open or confirm the order', function () {
    $order = trackingOrder(User::factory()->create(), ['status' => OrderStatus::Shipped->value]);

    $this->actingAs(User::factory()->create())
        ->get(route('orders.show', $order))
        ->assertNotFound();

    expect($order->fresh()->status)->toBe(OrderStatus::Shipped);
});

test('the tracking page shows the steps, timeline and the right actions', function () {
    $user = User::factory()->create();
    $order = trackingOrder($user, ['status' => OrderStatus::Pending->value]);

    $this->actingAs($user)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee($order->order_number)
        ->assertSee('Riwayat perjalanan')
        ->assertSee('Pesanan dibuat')
        ->assertSee('Produk dipesan')
        ->assertSee('Alamat pengiriman')
        ->assertSee('Butuh bantuan?')
        ->assertSee('Batalkan Pesanan')
        ->assertDontSee('Pesanan diterima');

    $shipped = trackingOrder($user, ['status' => OrderStatus::Shipped->value]);

    $this->get(route('orders.show', $shipped))
        ->assertOk()
        ->assertSee('Pesanan diterima')
        ->assertDontSee('Batalkan Pesanan');
});

test('a cancelled order shows the cancelled notice', function () {
    $user = User::factory()->create();
    $order = trackingOrder($user, ['status' => OrderStatus::Cancelled->value]);

    $this->actingAs($user)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('Pesanan ini telah dibatalkan.');
});

test('the tracking page lists the customer other orders', function () {
    $user = User::factory()->create();
    $order = trackingOrder($user);
    $other = trackingOrder($user, ['order_number' => 'INV-LAINNYA-1']);

    $this->actingAs($user)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('Pesanan lainnya')
        ->assertSee('INV-LAINNYA-1');
});

test('the orders list filters by status tab', function () {
    $user = User::factory()->create();
    trackingOrder($user, ['status' => OrderStatus::Pending->value]);
    trackingOrder($user, ['status' => OrderStatus::Shipped->value]);
    trackingOrder($user, ['status' => OrderStatus::Shipped->value]);

    $this->actingAs($user);

    $component = Livewire::test('pages::shop.orders.index');

    expect($component->instance()->orders->total())->toBe(3);

    $component->set('status', OrderStatus::Shipped->value);

    expect($component->instance()->orders->total())->toBe(2);

    $this->get(route('orders.index'))
        ->assertOk()
        ->assertSee('Semua')
        ->assertSee('Dikirim')
        ->assertSee('Selesai');
});

test('the admin order page shows the status history', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $order = trackingOrder(User::factory()->create());

    app(UpdateOrderStatus::class)->handle($order, OrderStatus::Processing);

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('Riwayat Status')
        ->assertSee('Pesanan dikonfirmasi dan sedang diproses');
});
