<?php

use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesOrders;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class, CreatesOrders::class);

test('a new customer sees an empty dashboard', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('user.dashboard'))
        ->assertOk()
        ->assertSee('Belum ada pesanan');
});

test('the dashboard shows only the customers own orders', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $user = User::factory()->create();
    $other = User::factory()->create();

    $mine = $this->placeOrderFor($user, $product, 1);
    $theirs = $this->placeOrderFor($other, $product, 1);

    $this->actingAs($user);

    $this->get(route('user.dashboard'))
        ->assertOk()
        ->assertSee($mine->order_number)
        ->assertDontSee($theirs->order_number);
});

test('the stats count active orders and leave cancelled ones out of total spent', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $user = User::factory()->create();

    $kept = $this->placeOrderFor($user, $product, 2);
    $cancelled = $this->placeOrderFor($user, $product, 1);

    app(UpdateOrderStatus::class)->handle($cancelled, OrderStatus::Cancelled);

    $this->actingAs($user);

    $stats = Livewire::test('pages::shop.dashboard')->instance()->stats;

    expect($stats['total'])->toBe(2);
    expect($stats['active'])->toBe(1);
    expect($stats['spent'])->toBe((int) $kept->total_amount);
    expect($stats['cart'])->toBe(0);
});

test('admins cannot open the customer dashboard', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $this->get(route('user.dashboard'))->assertForbidden();
});
