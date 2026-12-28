<?php

use App\Actions\Orders\PlaceOrder;
use App\Enums\UserRole;
use App\Exceptions\ReferralException;
use App\Models\AffiliateProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\CartService;
use App\Support\Rupiah;
use App\Support\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function referralAffiliate(string $code = 'HEMAT10', string $state = 'approved'): User
{
    $user = User::factory()->create();

    AffiliateProfile::factory()->for($user)->state(['status' => $state, 'code' => $code])->create();

    return $user->fresh();
}

function referralSeller(): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => 'approved'])->create();

    return $user->fresh();
}

/**
 * Isi keranjang pembeli dengan satu produk (milik penjual kalau $seller diisi, selain itu milik toko admin).
 */
function referralCart(User $buyer, ?User $seller = null, int $price = 100000): Product
{
    $attributes = [
        'approval_status' => 'approved',
        'price' => $price,
        'stock' => 10,
        'is_active' => true,
    ];

    if ($seller !== null) {
        $attributes['seller_profile_id'] = $seller->sellerProfile->id;
    }

    $product = Product::factory()->create($attributes);

    app(CartService::class)->add($buyer, $product, 1);

    return $product;
}

function referralShipping(): array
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

// --- Perhitungan ---

test('the referral discount is a percentage of each order after the voucher', function () {
    expect(PlaceOrder::referralDiscounts([0 => 100000], [0 => 20000], 10.0))->toBe([0 => 8000])
        ->and(PlaceOrder::referralDiscounts([0 => 100000, 5 => 50000], [0 => 0, 5 => 0], 10.0))->toBe([0 => 10000, 5 => 5000])
        ->and(PlaceOrder::referralDiscounts([0 => 99999], [], 2.5))->toBe([0 => 2499])
        ->and(PlaceOrder::referralDiscounts([0 => 100000], [], 0.0))->toBe([0 => 0]);
});

test('an order always keeps at least one rupiah to pay', function () {
    expect(PlaceOrder::referralDiscounts([0 => 1], [0 => 0], 100.0))->toBe([0 => 0])
        ->and(PlaceOrder::referralDiscounts([0 => 1000], [0 => 999], 100.0))->toBe([0 => 0]);
});

// --- Memesan dengan kode ---

test('an order with a referral code gets the discount and remembers the affiliate', function () {
    StoreSettings::put(['referral_discount_rate' => '10']);

    $affiliate = referralAffiliate();
    $buyer = User::factory()->create();
    referralCart($buyer);

    $order = app(PlaceOrder::class)->handle($buyer, referralShipping(), null, 'HEMAT10');

    expect($order->total_amount)->toBe(90000)
        ->and($order->referral_discount)->toBe(10000)
        ->and($order->referral_code)->toBe('HEMAT10')
        ->and($order->affiliate_profile_id)->toBe($affiliate->affiliateProfile->id)
        ->and($order->subtotal())->toBe(100000);
});

test('the code is not case sensitive', function () {
    StoreSettings::put(['referral_discount_rate' => '10']);

    referralAffiliate();
    $buyer = User::factory()->create();
    referralCart($buyer);

    $order = app(PlaceOrder::class)->handle($buyer, referralShipping(), null, ' hemat10 ');

    expect($order->referral_code)->toBe('HEMAT10')
        ->and($order->total_amount)->toBe(90000);
});

test('without a code nothing changes', function () {
    StoreSettings::put(['referral_discount_rate' => '10']);

    $buyer = User::factory()->create();
    referralCart($buyer);

    $order = app(PlaceOrder::class)->handle($buyer, referralShipping());

    expect($order->total_amount)->toBe(100000)
        ->and($order->referral_discount)->toBe(0)
        ->and($order->referral_code)->toBeNull()
        ->and($order->affiliate_profile_id)->toBeNull();
});

test('with a zero rate the code is still recorded for the affiliate', function () {
    $affiliate = referralAffiliate();
    $buyer = User::factory()->create();
    referralCart($buyer);

    $order = app(PlaceOrder::class)->handle($buyer, referralShipping(), null, 'HEMAT10');

    expect($order->total_amount)->toBe(100000)
        ->and($order->referral_discount)->toBe(0)
        ->and($order->affiliate_profile_id)->toBe($affiliate->affiliateProfile->id);
});

test('every order of a split checkout carries the code and its own discount', function () {
    StoreSettings::put(['referral_discount_rate' => '10']);

    $affiliate = referralAffiliate();
    $buyer = User::factory()->create();

    referralCart($buyer, referralSeller(), 100000);
    referralCart($buyer, null, 50000);

    app(PlaceOrder::class)->handle($buyer, referralShipping(), null, 'HEMAT10');

    $orders = Order::query()->where('user_id', $buyer->id)->orderBy('id')->get();

    expect($orders)->toHaveCount(2)
        ->and($orders->pluck('referral_discount')->sort()->values()->all())->toBe([5000, 10000])
        ->and($orders->sum('total_amount'))->toBe(135000)
        ->and($orders->pluck('referral_code')->unique()->all())->toBe(['HEMAT10'])
        ->and($orders->pluck('affiliate_profile_id')->unique()->all())->toBe([$affiliate->affiliateProfile->id]);
});

// --- Kode yang ditolak ---

test('your own code cannot be used and nothing is ordered', function () {
    StoreSettings::put(['referral_discount_rate' => '10']);

    $affiliate = referralAffiliate();
    referralCart($affiliate);

    expect(fn () => app(PlaceOrder::class)->handle($affiliate, referralShipping(), null, 'HEMAT10'))
        ->toThrow(ReferralException::class);

    expect(Order::count())->toBe(0)
        ->and($affiliate->cart->items()->count())->toBe(1);
});

test('unknown, suspended and pending codes are refused', function (string $state) {
    referralAffiliate('KODE1234', $state);
    $buyer = User::factory()->create();
    referralCart($buyer);

    expect(fn () => app(PlaceOrder::class)->handle($buyer, referralShipping(), null, 'KODE1234'))
        ->toThrow(ReferralException::class)
        ->and(fn () => app(PlaceOrder::class)->handle($buyer, referralShipping(), null, 'TIDAKADA'))
        ->toThrow(ReferralException::class);

    expect(Order::count())->toBe(0);
})->with(['suspended', 'pending', 'rejected']);

// --- Halaman checkout ---

test('the checkout applies and removes a referral code', function () {
    StoreSettings::put(['referral_discount_rate' => '10']);

    referralAffiliate();
    $buyer = User::factory()->create();
    referralCart($buyer);

    $this->actingAs($buyer);

    $component = Livewire::test('pages::shop.checkout')
        ->set('referralInput', 'hemat10')
        ->call('applyReferral')
        ->assertHasNoErrors()
        ->assertSet('referralCode', 'HEMAT10')
        ->assertSee('Diskon referral');

    expect($component->instance()->referralDiscount)->toBe(10000)
        ->and($component->instance()->total)->toBe(90000);

    $component->call('removeReferral');

    expect($component->instance()->referralDiscount)->toBe(0)
        ->and($component->instance()->total)->toBe(100000);
});

test('the checkout refuses a bad or own code with a message', function () {
    $affiliate = referralAffiliate();
    referralCart($affiliate);

    $this->actingAs($affiliate);

    Livewire::test('pages::shop.checkout')
        ->set('referralInput', 'HEMAT10')
        ->call('applyReferral')
        ->assertHasErrors('referralInput')
        ->assertSet('referralCode', '');

    Livewire::test('pages::shop.checkout')
        ->set('referralInput', 'TIDAKADA')
        ->call('applyReferral')
        ->assertHasErrors('referralInput');

    Livewire::test('pages::shop.checkout')
        ->set('referralInput', '')
        ->call('applyReferral')
        ->assertHasErrors('referralInput');
});

test('the total shown at checkout is what the orders add up to', function () {
    StoreSettings::put(['referral_discount_rate' => '7.5']);

    referralAffiliate();
    $buyer = User::factory()->create();

    referralCart($buyer, referralSeller(), 123457);
    referralCart($buyer, null, 98765);

    $this->actingAs($buyer);

    $component = Livewire::test('pages::shop.checkout')
        ->set('referralInput', 'HEMAT10')
        ->call('applyReferral')
        ->set('recipient_name', 'Siti Aminah')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Melati No. 5')
        ->set('city', 'Bandung')
        ->set('province', 'Jawa Barat')
        ->set('postal_code', '40111');

    $shown = $component->instance()->total;

    $component->call('placeOrder')->assertHasNoErrors();

    expect(Order::query()->where('user_id', $buyer->id)->sum('total_amount'))->toBe($shown);
});

test('a code that stops working at the last moment keeps the buyer at checkout', function () {
    StoreSettings::put(['referral_discount_rate' => '10']);

    $affiliate = referralAffiliate();
    $buyer = User::factory()->create();
    referralCart($buyer);

    $this->actingAs($buyer);

    $component = Livewire::test('pages::shop.checkout')
        ->set('referralInput', 'HEMAT10')
        ->call('applyReferral')
        ->set('recipient_name', 'Siti Aminah')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Melati No. 5')
        ->set('city', 'Bandung')
        ->set('province', 'Jawa Barat')
        ->set('postal_code', '40111');

    $affiliate->affiliateProfile->forceFill(['status' => 'suspended'])->save();

    $component->call('placeOrder')
        ->assertSet('referralCode', '')
        ->assertNoRedirect();

    expect(Order::count())->toBe(0);
});

// --- Tampilan pesanan ---

test('the referral discount shows on the order pages', function () {
    StoreSettings::put(['referral_discount_rate' => '10']);

    referralAffiliate();
    $seller = referralSeller();
    $buyer = User::factory()->create();
    referralCart($buyer, $seller);

    $order = app(PlaceOrder::class)->handle($buyer, referralShipping(), null, 'HEMAT10');

    $this->actingAs($buyer);
    Livewire::test('pages::shop.orders.show', ['order' => $order])
        ->assertSee('Kode referral HEMAT10')
        ->assertSee(Rupiah::format(10000));

    $this->actingAs($seller);
    Livewire::test('pages::seller.orders.show', ['order' => $order])
        ->assertSee('Kode referral HEMAT10');

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    Livewire::test('pages::admin.orders.show', ['order' => $order])
        ->assertSee('Kode referral HEMAT10');
});

// --- Pengaturan ---

test('the admin sets the affiliate percentages', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.store-settings')
        ->assertSet('referralDiscountRate', '0')
        ->assertSet('affiliatePointRate', '0')
        ->set('referralDiscountRate', '7,5')
        ->set('affiliatePointRate', '3')
        ->call('save')
        ->assertHasNoErrors();

    expect(StoreSettings::referralDiscountRate())->toBe(7.5)
        ->and(StoreSettings::affiliatePointRate())->toBe(3.0);

    Livewire::test('pages::admin.store-settings')
        ->assertSet('referralDiscountRate', '7.5')
        ->assertSet('affiliatePointRate', '3');
});

test('invalid affiliate percentages are rejected', function (string $field, string $value) {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.store-settings')
        ->set($field, $value)
        ->call('save')
        ->assertHasErrors($field);
})->with([
    'discount letters' => ['referralDiscountRate', 'abc'],
    'discount negative' => ['referralDiscountRate', '-1'],
    'discount too high' => ['referralDiscountRate', '21'],
    'discount decimals' => ['referralDiscountRate', '2.555'],
    'points letters' => ['affiliatePointRate', 'abc'],
    'points too high' => ['affiliatePointRate', '51'],
]);
