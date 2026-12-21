<?php

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Exceptions\VoucherException;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\Voucher;
use App\Services\CartService;
use App\Services\VoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function splitSeller(): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => 'approved'])->create();

    return $user->fresh();
}

function splitProduct(User $seller, int $price): Product
{
    return Product::factory()->create([
        'seller_profile_id' => $seller->sellerProfile->id,
        'approval_status' => 'approved',
        'price' => $price,
        'stock' => 10,
        'is_active' => true,
    ]);
}

/**
 * @param  array<int, Product>  $products
 */
function splitBuyer(array $products): User
{
    $buyer = User::factory()->create();

    foreach ($products as $product) {
        app(CartService::class)->add($buyer, $product, 1);
    }

    return $buyer;
}

/**
 * @return array<string, string|null>
 */
function splitShipping(): array
{
    return [
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function splitVoucher(array $attributes = []): Voucher
{
    return Voucher::create(array_merge([
        'code' => 'HEMAT10',
        'type' => 'percent',
        'value' => 10,
        'min_purchase' => 0,
        'is_active' => true,
    ], $attributes));
}

test('a voucher is shared across the orders of one checkout', function () {
    $a = splitSeller();
    $b = splitSeller();
    $voucher = splitVoucher();

    $buyer = splitBuyer([splitProduct($a, 100000), splitProduct($b, 200000)]);

    app(PlaceOrder::class)->handle($buyer, splitShipping(), 'HEMAT10');

    $orderA = Order::where('seller_profile_id', $a->sellerProfile->id)->firstOrFail();
    $orderB = Order::where('seller_profile_id', $b->sellerProfile->id)->firstOrFail();

    expect($orderA->discount_amount)->toBe(10000)
        ->and($orderA->total_amount)->toBe(90000)
        ->and($orderB->discount_amount)->toBe(20000)
        ->and($orderB->total_amount)->toBe(180000)
        ->and($orderA->voucher_id)->toBe($voucher->id)
        ->and($orderB->voucher_id)->toBe($voucher->id)
        ->and($voucher->fresh()->used_count)->toBe(1);
});

test('the minimum purchase is checked against the whole cart', function () {
    $a = splitSeller();
    $b = splitSeller();
    splitVoucher(['min_purchase' => 250000]);

    $buyer = splitBuyer([splitProduct($a, 100000), splitProduct($b, 200000)]);

    app(PlaceOrder::class)->handle($buyer, splitShipping(), 'HEMAT10');

    expect(Order::count())->toBe(2);
});

test('one checkout counts as a single voucher use for the customer', function () {
    $a = splitSeller();
    $b = splitSeller();
    $voucher = splitVoucher(['per_user_limit' => 1]);

    $buyer = splitBuyer([splitProduct($a, 100000), splitProduct($b, 200000)]);

    app(PlaceOrder::class)->handle($buyer, splitShipping(), 'HEMAT10');

    expect(Order::count())->toBe(2)
        ->and(app(VoucherService::class)->usedBy($voucher, $buyer))->toBe(1);

    app(CartService::class)->add($buyer, splitProduct($a, 50000), 1);

    expect(fn () => app(PlaceOrder::class)->handle($buyer, splitShipping(), 'HEMAT10'))
        ->toThrow(VoucherException::class);
});

test('voucher usage returns only after every order using it is cancelled', function () {
    $a = splitSeller();
    $b = splitSeller();
    $voucher = splitVoucher();

    $buyer = splitBuyer([splitProduct($a, 100000), splitProduct($b, 200000)]);

    app(PlaceOrder::class)->handle($buyer, splitShipping(), 'HEMAT10');

    $orderA = Order::where('seller_profile_id', $a->sellerProfile->id)->firstOrFail();
    $orderB = Order::where('seller_profile_id', $b->sellerProfile->id)->firstOrFail();

    app(UpdateOrderStatus::class)->handle($orderA, OrderStatus::Cancelled);

    expect($voucher->fresh()->used_count)->toBe(1);

    app(UpdateOrderStatus::class)->handle($orderB, OrderStatus::Cancelled);

    expect($voucher->fresh()->used_count)->toBe(0)
        ->and(app(VoucherService::class)->usedBy($voucher, $buyer))->toBe(0);
});
