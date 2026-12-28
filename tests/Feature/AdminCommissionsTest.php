<?php

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\CartService;
use App\Support\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function komisiStore(string $name): SellerProfile
{
    return SellerProfile::factory()
        ->for(User::factory()->create())
        ->state(['status' => 'approved', 'store_name' => $name])
        ->create();
}

function komisiOrder(SellerProfile $store, int $price, bool $complete = true): void
{
    $product = Product::factory()->create([
        'approval_status' => 'approved',
        'price' => $price,
        'stock' => 10,
        'is_active' => true,
        'seller_profile_id' => $store->id,
    ]);

    $buyer = User::factory()->create();
    app(CartService::class)->add($buyer, $product, 1);

    $order = app(PlaceOrder::class)->handle($buyer, [
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ]);

    if (! $complete) {
        return;
    }

    $action = app(UpdateOrderStatus::class);

    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed] as $status) {
        $order = $action->handle($order, $status);
    }
}

beforeEach(function () {
    StoreSettings::put(['commission_rate' => '10']);

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
});

test('commission is listed per store, biggest first', function () {
    $alpha = komisiStore('Toko Alpha');
    $beta = komisiStore('Toko Beta');

    komisiOrder($alpha, 100000);
    komisiOrder($beta, 200000);
    komisiOrder($beta, 50000);

    $component = Livewire::test('pages::admin.commissions')
        ->assertSee('Toko Alpha')
        ->assertSee('Toko Beta');

    $stores = $component->instance()->stores;

    expect($stores)->toHaveCount(2)
        ->and($stores[0]['name'])->toBe('Toko Beta')
        ->and($stores[0]['commission'])->toBe(25000)
        ->and($stores[0]['orders'])->toBe(2)
        ->and($stores[1]['commission'])->toBe(10000)
        ->and($component->instance()->totalCommission)->toBe(35000);
});

test('orders that are not completed give no commission', function () {
    komisiOrder(komisiStore('Toko Alpha'), 100000, complete: false);

    $component = Livewire::test('pages::admin.commissions');

    expect($component->instance()->stores)->toBe([])
        ->and($component->instance()->totalCommission)->toBe(0);
});

test('the order list can be narrowed to one store', function () {
    $alpha = komisiStore('Toko Alpha');
    $beta = komisiStore('Toko Beta');

    komisiOrder($alpha, 100000);
    komisiOrder($beta, 200000);

    $component = Livewire::test('pages::admin.commissions');

    expect($component->instance()->orders->total())->toBe(2);

    $component->call('filterStore', $alpha->id);

    expect($component->instance()->orders->total())->toBe(1)
        ->and($component->instance()->orders->first()->seller_profile_id)->toBe($alpha->id);

    $component->call('filterStore', null);

    expect($component->instance()->orders->total())->toBe(2);
});

test('customers cannot open the commission page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.commissions'))->assertForbidden();
});
