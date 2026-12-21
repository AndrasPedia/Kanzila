<?php

use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesOrders;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class, CreatesOrders::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->product = Product::factory()->create(['stock' => 10]);
    $this->order = $this->placeOrderFor($this->user, $this->product, 3);
    $this->updater = app(UpdateOrderStatus::class);
});

test('placing the order took the stock', function () {
    expect($this->product->fresh()->stock)->toBe(7);
});

test('cancelling an order returns the stock', function () {
    $this->updater->handle($this->order, OrderStatus::Cancelled);

    expect($this->order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($this->product->fresh()->stock)->toBe(10);
});

test('cancelling twice does not return the stock twice', function () {
    $this->updater->handle($this->order, OrderStatus::Cancelled);

    expect(fn () => $this->updater->handle($this->order, OrderStatus::Cancelled))
        ->toThrow(InvalidArgumentException::class);

    expect($this->product->fresh()->stock)->toBe(10);
});

test('stock is returned even when the product was deleted afterwards', function () {
    $this->product->delete();

    $this->updater->handle($this->order, OrderStatus::Cancelled);

    expect(Product::withTrashed()->find($this->product->id)->stock)->toBe(10);
});

test('an order moves through the normal flow', function () {
    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed] as $status) {
        $this->updater->handle($this->order, $status);

        expect($this->order->fresh()->status)->toBe($status);
    }
});

test('completed orders cannot be changed or cancelled', function () {
    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed] as $status) {
        $this->updater->handle($this->order, $status);
    }

    expect(fn () => $this->updater->handle($this->order, OrderStatus::Cancelled))
        ->toThrow(InvalidArgumentException::class);

    expect($this->order->fresh()->status)->toBe(OrderStatus::Completed)
        ->and($this->product->fresh()->stock)->toBe(7);
});

test('statuses cannot be skipped', function () {
    expect(fn () => $this->updater->handle($this->order, OrderStatus::Completed))
        ->toThrow(InvalidArgumentException::class);

    expect($this->order->fresh()->status)->toBe(OrderStatus::Pending);
});

test('a customer cancellation is refused once the order is being processed', function () {
    $this->updater->handle($this->order, OrderStatus::Processing);

    expect(fn () => $this->updater->handle($this->order, OrderStatus::Cancelled, OrderStatus::Pending))
        ->toThrow(InvalidArgumentException::class, 'sudah berubah');

    expect($this->order->fresh()->status)->toBe(OrderStatus::Processing)
        ->and($this->product->fresh()->stock)->toBe(7);
});
