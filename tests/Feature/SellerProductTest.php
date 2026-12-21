<?php

use App\Actions\Orders\PlaceOrder;
use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\CartService;
use App\Services\ProductApprovalService;
use App\Services\SellerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function sellerUser(string $state = 'approved'): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => $state])->create();

    return $user->fresh();
}

/**
 * @param  array<string, mixed>  $attributes
 */
function sellerProduct(User $owner, array $attributes = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_profile_id' => $owner->sellerProfile->id,
        'approval_status' => 'approved',
        'price' => 100000,
        'stock' => 10,
        'is_active' => true,
    ], $attributes));
}

/**
 * @param  array<string, string>  $overrides
 */
function fillSellerProductForm(mixed $component, array $overrides = []): mixed
{
    $values = array_merge([
        'name' => 'Tas Penjual',
        'category_id' => (string) Category::factory()->create()->id,
        'price' => '50000',
        'stock' => '5',
        'description' => 'Tas kuat dan ringan.',
    ], $overrides);

    foreach ($values as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

function sellerShippingData(): array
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

function productAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

// --- Menambah dan mengedit produk ---

test('an approved seller can add a product that waits for review', function () {
    $user = sellerUser();
    $this->actingAs($user);

    fillSellerProductForm(Livewire::test('pages::seller.products.form'))
        ->call('save')
        ->assertHasNoErrors();

    $product = Product::where('name', 'Tas Penjual')->firstOrFail();

    expect($product->seller_profile_id)->toBe($user->sellerProfile->id)
        ->and($product->approval_status)->toBe(ApprovalStatus::Pending)
        ->and($product->is_featured)->toBeFalse()
        ->and($product->slug)->toBe('tas-penjual');
});

test('invalid seller products are rejected', function (array $input, string $errorField) {
    $this->actingAs(sellerUser());

    fillSellerProductForm(Livewire::test('pages::seller.products.form'), $input)
        ->call('save')
        ->assertHasErrors($errorField);

    expect(Product::count())->toBe(0);
})->with([
    'empty name' => [['name' => ''], 'name'],
    'negative price' => [['price' => '-1'], 'price'],
    'no category' => [['category_id' => ''], 'category_id'],
]);

test('changing price and stock keeps an approved product approved', function () {
    $user = sellerUser();
    $product = sellerProduct($user);
    $this->actingAs($user);

    Livewire::test('pages::seller.products.form', ['product' => $product])
        ->set('price', '75000')
        ->set('stock', '3')
        ->call('save')
        ->assertHasNoErrors();

    $product->refresh();

    expect($product->price)->toBe(75000)
        ->and($product->stock)->toBe(3)
        ->and($product->approval_status)->toBe(ApprovalStatus::Approved);
});

test('changing the name or description sends the product back for review', function (string $field, string $value) {
    $user = sellerUser();
    $product = sellerProduct($user, ['approval_note' => null]);
    $this->actingAs($user);

    Livewire::test('pages::seller.products.form', ['product' => $product])
        ->set($field, $value)
        ->call('save')
        ->assertHasNoErrors();

    expect($product->fresh()->approval_status)->toBe(ApprovalStatus::Pending);
})->with([
    'name' => ['name', 'Nama Baru Produk'],
    'description' => ['description', 'Deskripsi yang sudah diganti total.'],
]);

test('saving a rejected product sends it back for review and clears the reason', function () {
    $user = sellerUser();
    $product = sellerProduct($user, ['approval_status' => 'rejected', 'approval_note' => 'Foto tidak jelas.']);
    $this->actingAs($user);

    Livewire::test('pages::seller.products.form', ['product' => $product])
        ->assertSee('Foto tidak jelas.')
        ->set('description', 'Deskripsi diperbaiki dengan lebih lengkap.')
        ->call('save');

    $product->refresh();

    expect($product->approval_status)->toBe(ApprovalStatus::Pending)
        ->and($product->approval_note)->toBeNull();
});

test('a suspended seller can no longer save', function () {
    $user = sellerUser();
    $this->actingAs($user);

    $component = fillSellerProductForm(Livewire::test('pages::seller.products.form'));

    app(SellerService::class)->suspend($user->sellerProfile, 'Pelanggaran aturan toko.');
    $this->actingAs($user->fresh());

    $component->call('save')->assertStatus(403);

    expect(Product::count())->toBe(0);
});

// --- Kepemilikan ---

test('a seller only sees and edits their own products', function () {
    $a = sellerUser();
    $b = sellerUser();
    $productA = sellerProduct($a, ['name' => 'Milik Penjual A']);
    sellerProduct($b, ['name' => 'Milik Penjual B']);

    $this->actingAs($a);

    Livewire::test('pages::seller.products.index')
        ->assertSee('Milik Penjual A')
        ->assertDontSee('Milik Penjual B');

    $this->get(route('seller.products.edit', $productA))->assertOk();

    $this->actingAs($b);

    $this->get(route('seller.products.edit', $productA))->assertNotFound();
});

test('a seller cannot delete another sellers product', function () {
    $a = sellerUser();
    $b = sellerUser();
    $productA = sellerProduct($a);

    $this->actingAs($b);

    Livewire::test('pages::seller.products.index')
        ->call('confirmDelete', $productA->id)
        ->assertStatus(404);

    expect($productA->fresh())->not->toBeNull();
});

test('a seller can delete their own product', function () {
    $user = sellerUser();
    $product = sellerProduct($user);
    $this->actingAs($user);

    Livewire::test('pages::seller.products.index')
        ->call('confirmDelete', $product->id)
        ->call('delete');

    expect(Product::find($product->id))->toBeNull()
        ->and(Product::withTrashed()->find($product->id))->not->toBeNull();
});

test('the seller list shows the rejection reason', function () {
    $user = sellerUser();
    sellerProduct($user, ['approval_status' => 'rejected', 'approval_note' => 'Foto tidak jelas.']);
    $this->actingAs($user);

    Livewire::test('pages::seller.products.index')
        ->assertSee('Ditolak')
        ->assertSee('Foto tidak jelas.');
});

test('only approved sellers can open the seller product pages', function () {
    $this->get(route('seller.products.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());
    $this->get(route('seller.products.index'))->assertForbidden();
    $this->get(route('seller.products.create'))->assertForbidden();

    $this->actingAs(sellerUser('suspended'));
    $this->get(route('seller.products.index'))->assertForbidden();

    $this->actingAs(sellerUser());
    $this->get(route('seller.products.index'))->assertOk();
    $this->get(route('seller.products.create'))->assertOk();
});

// --- Tampil di toko ---

test('products that are not approved stay out of the storefront', function (string $status) {
    $user = sellerUser();
    $product = sellerProduct($user, ['name' => 'Produk Tertahan', 'approval_status' => $status]);

    Livewire::test('pages::shop.products')->assertDontSee('Produk Tertahan');
    Livewire::test('pages::shop.home')->assertDontSee('Produk Tertahan');

    $this->get(route('shop.product', $product->slug))->assertNotFound();

    expect(fn () => app(CartService::class)->add(User::factory()->create(), $product))
        ->toThrow(InvalidArgumentException::class);
})->with(['pending', 'rejected']);

test('an approved seller product shows up and can be bought', function () {
    $user = sellerUser();
    $product = sellerProduct($user, ['name' => 'Produk Resmi']);

    Livewire::test('pages::shop.products')->assertSee('Produk Resmi');

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('Dijual oleh')
        ->assertSee($user->sellerProfile->store_name);

    $buyer = User::factory()->create();
    app(CartService::class)->add($buyer, $product, 2);

    expect(app(CartService::class)->items($buyer))->toHaveCount(1);
});

test('a suspended seller hides their products until reinstated', function () {
    $user = sellerUser();
    $product = sellerProduct($user, ['name' => 'Produk Aktif Toko']);

    Livewire::test('pages::shop.products')->assertSee('Produk Aktif Toko');

    app(SellerService::class)->suspend($user->sellerProfile, 'Banyak keluhan pembeli.');

    Livewire::test('pages::shop.products')->assertDontSee('Produk Aktif Toko');
    $this->get(route('shop.product', $product->slug))->assertNotFound();

    app(SellerService::class)->reinstate($user->sellerProfile);

    Livewire::test('pages::shop.products')->assertSee('Produk Aktif Toko');
});

test('store products are not affected by seller rules', function () {
    $product = Product::factory()->create(['name' => 'Produk Milik Toko', 'is_active' => true, 'stock' => 5]);

    Livewire::test('pages::shop.products')->assertSee('Produk Milik Toko');

    $this->get(route('shop.product', $product->slug))->assertOk()->assertDontSee('Dijual oleh');
});

// --- Membeli ---

test('a seller cannot buy their own product', function () {
    $user = sellerUser();
    $product = sellerProduct($user);

    expect(fn () => app(CartService::class)->add($user, $product))
        ->toThrow(InvalidArgumentException::class, 'produk tokomu sendiri');
});

test('checkout refuses a cart that holds the sellers own product', function () {
    $user = sellerUser();
    $product = sellerProduct($user);

    $user->cart()->firstOrCreate()->items()->create(['product_id' => $product->id, 'quantity' => 1]);

    expect(fn () => app(PlaceOrder::class)->handle($user, sellerShippingData()))
        ->toThrow(InvalidArgumentException::class, 'produk tokomu sendiri');
});

test('checkout refuses a product whose seller was suspended meanwhile', function () {
    $seller = sellerUser();
    $product = sellerProduct($seller);

    $buyer = User::factory()->create();
    app(CartService::class)->add($buyer, $product, 1);

    app(SellerService::class)->suspend($seller->sellerProfile, 'Pelanggaran aturan toko.');

    expect(fn () => app(PlaceOrder::class)->handle($buyer, sellerShippingData()))
        ->toThrow(InvalidArgumentException::class, 'sudah tidak tersedia');
});

// --- Peninjauan admin ---

test('an admin can approve a seller product', function () {
    $product = sellerProduct(sellerUser(), ['approval_status' => 'pending']);
    $this->actingAs(productAdmin());

    Livewire::test('pages::admin.products.index')->call('approve', $product->id);

    expect($product->fresh()->approval_status)->toBe(ApprovalStatus::Approved);
});

test('rejecting a product needs a reason and shows it to the seller', function () {
    $product = sellerProduct(sellerUser(), ['approval_status' => 'pending']);
    $this->actingAs(productAdmin());

    $component = Livewire::test('pages::admin.products.index')
        ->call('openReject', $product->id)
        ->call('reject')
        ->assertHasErrors('note');

    expect($product->fresh()->approval_status)->toBe(ApprovalStatus::Pending);

    $component->set('note', 'Foto tidak jelas.')->call('reject')->assertHasNoErrors();

    $product->refresh();

    expect($product->approval_status)->toBe(ApprovalStatus::Rejected)
        ->and($product->approval_note)->toBe('Foto tidak jelas.');
});

test('an approved product can be pulled back', function () {
    $product = sellerProduct(sellerUser());

    app(ProductApprovalService::class)->reject($product, 'Barang tidak diperbolehkan.');

    expect($product->fresh()->approval_status)->toBe(ApprovalStatus::Rejected);
});

test('store products do not need approval', function () {
    $product = Product::factory()->create();

    expect(fn () => app(ProductApprovalService::class)->approve($product))
        ->toThrow(InvalidArgumentException::class, 'tidak memerlukan persetujuan');
});

test('the admin list can be filtered by approval status', function () {
    $user = sellerUser();
    sellerProduct($user, ['name' => 'Produk Menunggu', 'approval_status' => 'pending']);
    sellerProduct($user, ['name' => 'Produk Disetujui']);

    $this->actingAs(productAdmin());

    Livewire::test('pages::admin.products.index')
        ->assertSee('Produk Menunggu')
        ->assertSee('Produk Disetujui')
        ->assertSee('1 menunggu persetujuan')
        ->set('approval', 'pending')
        ->assertSee('Produk Menunggu')
        ->assertDontSee('Produk Disetujui');
});
