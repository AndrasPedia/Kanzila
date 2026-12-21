<?php

use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $productAttributes
 * @return array{0: User, 1: Product}
 */
function customerWithCartItem(int $quantity = 1, array $productAttributes = []): array
{
    $user = User::factory()->create();
    $product = Product::factory()->create(array_merge(['stock' => 10, 'price' => 25000], $productAttributes));

    app(CartService::class)->add($user, $product, $quantity);

    return [$user, $product];
}

test('the public cart opens in the shop layout', function () {
    [$user, $product] = customerWithCartItem(1, ['name' => 'Tas Kanvas']);

    $this->actingAs($user)
        ->get(route('cart'))
        ->assertOk()
        ->assertSee('Keranjang belanja')
        ->assertSee('Tas Kanvas')
        ->assertDontSee('Menu Saya');
});

test('the dashboard cart opens in the dashboard layout', function () {
    [$user, $product] = customerWithCartItem(1, ['name' => 'Tas Kanvas']);

    $this->actingAs($user)
        ->get(route('account.cart'))
        ->assertOk()
        ->assertSee('Menu Saya')
        ->assertSee('Tas Kanvas');
});

test('guests are sent to login from both carts', function () {
    $this->get(route('cart'))->assertRedirect(route('login'));
    $this->get(route('account.cart'))->assertRedirect(route('login'));
});

test('both carts show an empty state', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('cart'))->assertOk()->assertSee('Keranjangmu masih kosong');
    $this->get(route('account.cart'))->assertOk()->assertSee('Keranjang Anda masih kosong');
});

test('quantities can be changed and items removed in both carts', function (string $component) {
    [$user, $product] = customerWithCartItem(1);
    $this->actingAs($user);

    $item = $user->cart->items()->first();

    Livewire::test($component)->call('increment', $item->id);
    expect($item->fresh()->quantity)->toBe(2);

    Livewire::test($component)->call('decrement', $item->id);
    expect($item->fresh()->quantity)->toBe(1);

    Livewire::test($component)->call('remove', $item->id);
    expect($user->cart->items()->count())->toBe(0);
})->with([
    'public cart' => 'pages::shop.cart',
    'dashboard cart' => 'pages::shop.account-cart',
]);

test('the quantity cannot go above the stock in either cart', function (string $component) {
    [$user, $product] = customerWithCartItem(2, ['stock' => 2]);
    $this->actingAs($user);

    $item = $user->cart->items()->first();

    Livewire::test($component)->call('increment', $item->id);

    expect($item->fresh()->quantity)->toBe(2);
})->with([
    'public cart' => 'pages::shop.cart',
    'dashboard cart' => 'pages::shop.account-cart',
]);

test('both carts show the same total', function () {
    [$user, $product] = customerWithCartItem(2, ['price' => 25000]);
    $this->actingAs($user);

    foreach (['pages::shop.cart', 'pages::shop.account-cart'] as $component) {
        expect(Livewire::test($component)->instance()->total)->toBe(50000);
    }
});

test('a change made in one cart shows up in the other', function () {
    [$user, $product] = customerWithCartItem(1);
    $this->actingAs($user);

    $item = $user->cart->items()->first();

    Livewire::test('pages::shop.cart')->call('increment', $item->id);

    expect(Livewire::test('pages::shop.account-cart')->instance()->itemCount)->toBe(2);
});
