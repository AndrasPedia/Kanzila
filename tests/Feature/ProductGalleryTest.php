<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

test('the product page shows the cover and extra photos', function () {
    $product = Product::factory()->create(['image_path' => 'products/cover.jpg', 'is_active' => true]);
    $product->images()->create(['path' => 'products/extra-1.jpg', 'position' => 1]);
    $product->images()->create(['path' => 'products/extra-2.jpg', 'position' => 2]);

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('products/cover.jpg')
        ->assertSee('products/extra-1.jpg')
        ->assertSee('products/extra-2.jpg')
        ->assertSee('Deskripsi');
});

test('a product without extra photos still renders', function () {
    $product = Product::factory()->create(['image_path' => null, 'is_active' => true]);

    $this->get(route('shop.product', $product->slug))->assertOk();
});

test('related products appear under the new heading', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $sibling = Product::factory()->create(['category_id' => $category->id, 'is_active' => true, 'name' => 'Saudara Produk']);

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('Produk terkait')
        ->assertSee('Saudara Produk');
});

test('an admin can save a product with several extra photos', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    $category = Category::factory()->create();

    Livewire::test('pages::admin.products.form')
        ->set('name', 'Tas Galeri')
        ->set('category_id', (string) $category->id)
        ->set('price', '100000')
        ->set('stock', '5')
        ->set('newPhotos', [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')])
        ->call('save')
        ->assertHasNoErrors();

    $product = Product::where('name', 'Tas Galeri')->firstOrFail();

    expect($product->images)->toHaveCount(2);

    foreach ($product->images as $image) {
        Storage::disk('public')->assertExists($image->path);
    }
});

test('no more than five extra photos are accepted', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $files = collect(range(1, 6))->map(fn ($i) => UploadedFile::fake()->image("foto-{$i}.jpg"))->all();

    $component = Livewire::test('pages::admin.products.form')
        ->set('newPhotos', $files)
        ->assertHasErrors('newPhotos');

    expect($component->get('photos'))->toHaveCount(5);
});

test('a non-image file is not queued', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $component = Livewire::test('pages::admin.products.form')
        ->set('newPhotos', [UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')])
        ->assertHasErrors(['newPhotos.0']);

    expect($component->get('photos'))->toBe([]);
});

test('removing an existing extra photo deletes the row and the file on save', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $product = Product::factory()->create();
    Storage::disk('public')->put('products/old.jpg', 'x');
    $image = $product->images()->create(['path' => 'products/old.jpg', 'position' => 1]);

    Livewire::test('pages::admin.products.form', ['product' => $product])
        ->call('removeExisting', $image->id)
        ->call('save')
        ->assertHasNoErrors();

    expect($product->images()->count())->toBe(0);

    Storage::disk('public')->assertMissing('products/old.jpg');
});

test('a queued photo can be cancelled before saving', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $component = Livewire::test('pages::admin.products.form')
        ->set('newPhotos', [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')])
        ->call('removeQueued', 0);

    expect($component->get('photos'))->toHaveCount(1);
});
