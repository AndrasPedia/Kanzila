<?php

use App\Models\AffiliateProfile;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Support\ReferralLink;
use App\Support\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function linkAffiliate(string $code = 'PROMO10'): User
{
    $user = User::factory()->create();

    AffiliateProfile::factory()->for($user)->state(['status' => 'approved', 'code' => $code])->create();

    return $user->fresh();
}

/**
 * Pembeli dengan satu barang Rp 100.000 di keranjang, siap ke checkout.
 */
function linkBuyerWithCart(?User $buyer = null): User
{
    $buyer ??= User::factory()->create();

    $product = Product::factory()->create([
        'approval_status' => 'approved',
        'price' => 100000,
        'stock' => 10,
        'is_active' => true,
    ]);

    app(CartService::class)->add($buyer, $product, 1);

    return $buyer;
}

beforeEach(function () {
    StoreSettings::put(['referral_discount_rate' => '10']);
});

// --- Menyimpan kode dari tautan ---

test('opening a referral link remembers the code in uppercase', function () {
    $this->get('/?ref=hemat10')->assertCookie(ReferralLink::COOKIE, 'HEMAT10');
});

test('a link without a usable code sets nothing', function () {
    $this->get('/')->assertCookieMissing(ReferralLink::COOKIE);
    $this->get('/?ref=abc')->assertCookieMissing(ReferralLink::COOKIE);
    $this->get('/?ref=HEMAT-10')->assertCookieMissing(ReferralLink::COOKIE);
    $this->get('/?ref[]=HEMAT10')->assertCookieMissing(ReferralLink::COOKIE);
});

test('the link helper builds the shop url with the code', function () {
    expect(ReferralLink::url('PROMO10'))->toBe(url('/').'/?ref=PROMO10')
        ->and(ReferralLink::normalize(' promo10 '))->toBe('PROMO10')
        ->and(ReferralLink::normalize('x'))->toBeNull()
        ->and(ReferralLink::normalize(null))->toBeNull();
});

// --- Dashboard ---

test('the affiliate dashboard shows the referral link', function () {
    $affiliate = linkAffiliate('PROMO10');

    $this->actingAs($affiliate);

    Livewire::test('pages::affiliate.dashboard')
        ->assertSee(ReferralLink::url('PROMO10'))
        ->assertSee('Salin tautan');
});

// --- Checkout ---

test('a code remembered from a link is applied at checkout', function () {
    linkAffiliate('PROMO10');

    $this->actingAs(linkBuyerWithCart());

    $component = Livewire::withCookies([ReferralLink::COOKIE => 'PROMO10'])
        ->test('pages::shop.checkout')
        ->assertSet('referralCode', 'PROMO10');

    expect($component->instance()->referralDiscount)->toBe(10000)
        ->and($component->instance()->total)->toBe(90000);
});

test('checkout works as before when there is no remembered code', function () {
    linkAffiliate('PROMO10');

    $this->actingAs(linkBuyerWithCart());

    $component = Livewire::test('pages::shop.checkout')
        ->assertSet('referralCode', '');

    expect($component->instance()->total)->toBe(100000);
});

test('a remembered code that no longer works is ignored without an error', function () {
    $affiliate = linkAffiliate('PROMO10');
    $affiliate->affiliateProfile->forceFill(['status' => 'suspended'])->save();

    $this->actingAs(linkBuyerWithCart());

    Livewire::withCookies([ReferralLink::COOKIE => 'PROMO10'])
        ->test('pages::shop.checkout')
        ->assertSet('referralCode', '')
        ->assertHasNoErrors();

    Livewire::withCookies([ReferralLink::COOKIE => 'TIDAKADA'])
        ->test('pages::shop.checkout')
        ->assertSet('referralCode', '')
        ->assertHasNoErrors();
});

test('an affiliate opening their own link gets no discount', function () {
    $affiliate = linkAffiliate('PROMO10');

    $this->actingAs(linkBuyerWithCart($affiliate));

    Livewire::withCookies([ReferralLink::COOKIE => 'PROMO10'])
        ->test('pages::shop.checkout')
        ->assertSet('referralCode', '')
        ->assertHasNoErrors();
});
