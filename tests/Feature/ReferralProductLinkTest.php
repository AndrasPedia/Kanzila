<?php

use App\Models\AffiliateProfile;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Support\ReferralLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function productLinkAffiliate(string $code = 'PROMO10'): User
{
    $user = User::factory()->create();

    AffiliateProfile::factory()->for($user)->state(['status' => 'approved', 'code' => $code])->create();

    return $user->fresh();
}

function productLinkProduct(string $name, array $state = []): Product
{
    return Product::factory()->create([
        'name' => $name,
        'approval_status' => 'approved',
        'price' => 100000,
        'stock' => 10,
        'is_active' => true,
        ...$state,
    ]);
}

test('the product link points to the product page with the code', function () {
    $product = productLinkProduct('Sepatu Lari Biru');

    expect(ReferralLink::productUrl($product, 'PROMO10'))
        ->toBe(route('shop.product', $product).'?ref=PROMO10');
});

test('opening a product link shows the product and remembers the code', function () {
    $product = productLinkProduct('Sepatu Lari Biru');

    $this->get(ReferralLink::productUrl($product, 'promo10'))
        ->assertOk()
        ->assertSee('Sepatu Lari Biru')
        ->assertCookie(ReferralLink::COOKIE, 'PROMO10');
});

test('the dashboard finds products and offers a link for each', function () {
    $product = productLinkProduct('Sepatu Lari Biru');
    productLinkProduct('Tas Kulit Cokelat');

    $this->actingAs(productLinkAffiliate('PROMO10'));

    Livewire::test('pages::affiliate.dashboard')
        ->set('productSearch', 'sepatu')
        ->assertSee('Sepatu Lari Biru')
        ->assertSee($product->slug)
        ->assertSee('?ref=PROMO10')
        ->assertDontSee('Tas Kulit Cokelat');
});

test('a search needs at least two letters', function () {
    productLinkProduct('Sepatu Lari Biru');

    $this->actingAs(productLinkAffiliate());

    Livewire::test('pages::affiliate.dashboard')
        ->set('productSearch', 'S')
        ->assertSee('Ketik minimal 2 huruf')
        ->assertDontSee('Sepatu Lari Biru');
});

test('products that are not on sale cannot be linked', function () {
    productLinkProduct('Sepatu Nonaktif', ['is_active' => false]);
    productLinkProduct('Sepatu Menunggu', ['approval_status' => 'pending']);

    $suspended = SellerProfile::factory()
        ->for(User::factory()->create())
        ->state(['status' => 'suspended'])
        ->create();

    productLinkProduct('Sepatu Toko Ditangguhkan', ['seller_profile_id' => $suspended->id]);

    $this->actingAs(productLinkAffiliate());

    Livewire::test('pages::affiliate.dashboard')
        ->set('productSearch', 'Sepatu')
        ->assertSee('Produk tidak ditemukan')
        ->assertDontSee('Sepatu Nonaktif')
        ->assertDontSee('Sepatu Menunggu')
        ->assertDontSee('Sepatu Toko Ditangguhkan');
});
