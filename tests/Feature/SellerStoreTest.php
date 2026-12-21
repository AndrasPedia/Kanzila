<?php

use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function storeSeller(string $state = 'approved'): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => $state])->create();

    return $user->fresh();
}

/**
 * @param  array<string, mixed>  $attributes
 */
function storeProduct(User $seller, array $attributes = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_profile_id' => $seller->sellerProfile->id,
        'approval_status' => 'approved',
        'is_active' => true,
        'stock' => 5,
    ], $attributes));
}

// --- Halaman toko publik ---

test('anyone can open the page of an approved store', function () {
    $seller = storeSeller();

    $this->get(route('store.show', $seller->sellerProfile->slug))
        ->assertOk()
        ->assertSee($seller->sellerProfile->store_name)
        ->assertSee($seller->sellerProfile->description);
});

test('the store page only lists its own visible products', function () {
    $a = storeSeller();
    $b = storeSeller();

    storeProduct($a, ['name' => 'Produk Milik A']);
    storeProduct($a, ['name' => 'Produk A Tertahan', 'approval_status' => 'pending']);
    storeProduct($a, ['name' => 'Produk A Nonaktif', 'is_active' => false]);
    storeProduct($b, ['name' => 'Produk Milik B']);
    Product::factory()->create(['name' => 'Produk Milik Toko Admin', 'is_active' => true, 'stock' => 5]);

    Livewire::test('pages::shop.store', ['slug' => $a->sellerProfile->slug])
        ->assertSee('Produk Milik A')
        ->assertDontSee('Produk A Tertahan')
        ->assertDontSee('Produk A Nonaktif')
        ->assertDontSee('Produk Milik B')
        ->assertDontSee('Produk Milik Toko Admin');
});

test('products can be searched inside a store', function () {
    $seller = storeSeller();
    storeProduct($seller, ['name' => 'Kopi Arabika']);
    storeProduct($seller, ['name' => 'Teh Melati']);

    Livewire::test('pages::shop.store', ['slug' => $seller->sellerProfile->slug])
        ->set('search', 'Kopi')
        ->assertSee('Kopi Arabika')
        ->assertDontSee('Teh Melati');
});

test('stores that are not approved cannot be opened', function (string $state) {
    $seller = storeSeller($state);

    $this->get(route('store.show', $seller->sellerProfile->slug))->assertNotFound();
})->with(['pending', 'rejected', 'suspended']);

test('an unknown store returns not found', function () {
    $this->get(route('store.show', 'toko-tidak-ada'))->assertNotFound();
});

test('a suspended store disappears and returns after reinstatement', function () {
    $seller = storeSeller();
    $slug = $seller->sellerProfile->slug;

    $this->get(route('store.show', $slug))->assertOk();

    $seller->sellerProfile->forceFill(['status' => 'suspended'])->save();

    $this->get(route('store.show', $slug))->assertNotFound();

    $seller->sellerProfile->forceFill(['status' => 'approved'])->save();

    $this->get(route('store.show', $slug))->assertOk();
});

test('the product page links to the store page', function () {
    $seller = storeSeller();
    $product = storeProduct($seller);

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee(route('store.show', $seller->sellerProfile->slug));
});

// --- Logo ---

test('a seller can upload a store logo', function () {
    Storage::fake('public');

    $seller = storeSeller();
    $this->actingAs($seller);

    Livewire::test('pages::seller.settings')
        ->set('logo', UploadedFile::fake()->image('logo.png', 300, 300))
        ->call('save')
        ->assertHasNoErrors();

    $path = $seller->sellerProfile->fresh()->logo_path;

    expect($path)->not->toBeNull();

    Storage::disk('public')->assertExists($path);
});

test('uploading a new logo removes the old file', function () {
    Storage::fake('public');

    $seller = storeSeller();
    $this->actingAs($seller);

    $component = Livewire::test('pages::seller.settings')
        ->set('logo', UploadedFile::fake()->image('satu.png'))
        ->call('save');

    $first = $seller->sellerProfile->fresh()->logo_path;

    $component->set('logo', UploadedFile::fake()->image('dua.png'))->call('save');

    $second = $seller->sellerProfile->fresh()->logo_path;

    expect($second)->not->toBe($first);

    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
});

test('a seller can remove the logo', function () {
    Storage::fake('public');

    $seller = storeSeller();
    $this->actingAs($seller);

    $component = Livewire::test('pages::seller.settings')
        ->set('logo', UploadedFile::fake()->image('logo.png'))
        ->call('save');

    $path = $seller->sellerProfile->fresh()->logo_path;

    $component->call('removeLogo');

    expect($seller->sellerProfile->fresh()->logo_path)->toBeNull();

    Storage::disk('public')->assertMissing($path);
});

test('invalid logo files are rejected', function (string $kind) {
    Storage::fake('public');

    $seller = storeSeller();
    $this->actingAs($seller);

    $file = $kind === 'pdf'
        ? UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')
        : UploadedFile::fake()->image('besar.png')->size(3000);

    Livewire::test('pages::seller.settings')
        ->set('logo', $file)
        ->call('save')
        ->assertHasErrors('logo');

    expect($seller->sellerProfile->fresh()->logo_path)->toBeNull();
})->with(['pdf', 'too large']);

test('the store page shows the logo when one is set', function () {
    Storage::fake('public');

    $seller = storeSeller();
    $seller->sellerProfile->forceFill(['logo_path' => 'sellers/logo-toko.png'])->save();

    $this->get(route('store.show', $seller->sellerProfile->slug))
        ->assertOk()
        ->assertSee('Logo '.$seller->sellerProfile->store_name, false);
});
