<?php

use App\Actions\Orders\PlaceOrder;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesOrders;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class, CreatesOrders::class);

beforeEach(function () {
    $this->buyer = User::factory()->create();
    $this->first = Product::factory()->createOne(['stock' => 10, 'price' => 100000, 'name' => 'Produk Pilihan Satu']);
    $this->second = Product::factory()->createOne(['stock' => 10, 'price' => 50000, 'name' => 'Produk Pilihan Dua']);

    app(CartService::class)->add($this->buyer, $this->first, 1);
    app(CartService::class)->add($this->buyer, $this->second, 2);

    $this->firstItem = CartItem::where('product_id', $this->first->id)->first();
    $this->secondItem = CartItem::where('product_id', $this->second->id)->first();
});

test('all products are selected by default in the cart', function () {
    $component = Livewire::actingAs($this->buyer)->test('pages::shop.cart');

    expect($component->instance()->selectedItems)->toHaveCount(2)
        ->and($component->instance()->total)->toBe(200000);
});

test('unchecking a product lowers the total', function () {
    $component = Livewire::actingAs($this->buyer)
        ->test('pages::shop.cart')
        ->set('selected', [(string) $this->firstItem->id]);

    expect($component->instance()->total)->toBe(100000)
        ->and($component->instance()->selectedCount)->toBe(1);
});

test('select all toggles every product', function () {
    $component = Livewire::actingAs($this->buyer)
        ->test('pages::shop.cart')
        ->call('toggleAll');

    expect($component->instance()->selectedItems)->toHaveCount(0);

    $component->call('toggleAll');

    expect($component->instance()->selectedItems)->toHaveCount(2);
});

test('checkout with nothing selected stays on the cart', function () {
    Livewire::actingAs($this->buyer)
        ->test('pages::shop.cart')
        ->set('selected', [])
        ->call('checkout')
        ->assertNoRedirect();

    expect(session('checkout_items'))->toBeNull();
});

test('checkout sends only the selected items to the checkout page', function () {
    Livewire::actingAs($this->buyer)
        ->test('pages::shop.cart')
        ->set('selected', [(string) $this->secondItem->id])
        ->call('checkout')
        ->assertRedirect(route('checkout', ['pilih' => 1]));

    expect(session('checkout_items'))->toBe([$this->secondItem->id]);
});

test('the checkout page lists only the selected items', function () {
    session(['checkout_items' => [$this->firstItem->id]]);

    Livewire::actingAs($this->buyer)
        ->withQueryParams(['pilih' => 1])
        ->test('pages::shop.checkout')
        ->assertSee('Produk Pilihan Satu')
        ->assertDontSee('Produk Pilihan Dua');
});

test('the checkout page still lists the whole cart without a selection', function () {
    session(['checkout_items' => [$this->firstItem->id]]);

    Livewire::actingAs($this->buyer)
        ->test('pages::shop.checkout')
        ->assertSee('Produk Pilihan Satu')
        ->assertSee('Produk Pilihan Dua');
});

test('placing an order with selected items keeps the others in the cart', function () {
    $order = app(PlaceOrder::class)->handle(
        $this->buyer,
        $this->shippingData(),
        null,
        null,
        null,
        [$this->firstItem->id],
    );

    expect($order->total_amount)->toBe(100000)
        ->and($order->items)->toHaveCount(1)
        ->and($this->first->fresh()->stock)->toBe(9)
        ->and($this->second->fresh()->stock)->toBe(10)
        ->and(CartItem::count())->toBe(1)
        ->and(CartItem::first()->product_id)->toBe($this->second->id);
});
