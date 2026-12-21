<?php

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesOrders;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class, CreatesOrders::class);

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->stranger = User::factory()->create();
    $this->order = $this->placeOrderFor($this->owner, Product::factory()->create());
});

test('the owner can view their order', function () {
    $this->actingAs($this->owner)
        ->get(route('orders.show', $this->order))
        ->assertOk()
        ->assertSee($this->order->order_number)
        ->assertSee('Batalkan Pesanan');
});

test('another customer gets a 404 for someone elses order', function () {
    $this->actingAs($this->stranger)
        ->get(route('orders.show', $this->order))
        ->assertNotFound();
});

test('the order list only shows the customers own orders', function () {
    $strangerOrder = $this->placeOrderFor($this->stranger, Product::factory()->create());

    $this->actingAs($this->owner)
        ->get(route('orders.index'))
        ->assertOk()
        ->assertSee($this->order->order_number)
        ->assertDontSee($strangerOrder->order_number);
});

test('an admin can view any order from the admin area', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
        ->get(route('admin.orders.show', $this->order))
        ->assertOk()
        ->assertSee($this->order->order_number);
});

test('the address page only shows the customers own addresses', function () {
    $address = [
        'recipient_name' => 'Penerima',
        'phone' => '081234567890',
        'address' => 'Jl. Contoh No. 1',
        'city' => 'Semarang',
        'province' => 'Jawa Tengah',
        'postal_code' => '50132',
        'is_default' => true,
    ];

    $this->owner->addresses()->create([...$address, 'label' => 'Rumah Pemilik']);
    $this->stranger->addresses()->create([...$address, 'label' => 'Kantor Orang Lain']);

    $this->actingAs($this->owner)
        ->get(route('account.addresses'))
        ->assertOk()
        ->assertSee('Rumah Pemilik')
        ->assertDontSee('Kantor Orang Lain');
});
