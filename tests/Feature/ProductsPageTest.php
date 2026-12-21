<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the products page is open to guests', function () {
    Product::factory()->create(['name' => 'Kaos Polos Biru']);

    $this->get(route('products'))
        ->assertOk()
        ->assertSee('Semua produk')
        ->assertSee('Kaos Polos Biru');
});

test('inactive products are not listed', function () {
    Product::factory()->create(['name' => 'Produk Aktif']);
    Product::factory()->create(['name' => 'Produk Nonaktif', 'is_active' => false]);

    $this->get(route('products'))
        ->assertSee('Produk Aktif')
        ->assertDontSee('Produk Nonaktif');
});

test('products can be filtered by category', function () {
    $fashion = Category::factory()->create(['name' => 'Fashion', 'slug' => 'fashion']);
    $dapur = Category::factory()->create(['name' => 'Dapur', 'slug' => 'dapur']);

    Product::factory()->create(['name' => 'Kemeja Putih', 'category_id' => $fashion->id]);
    Product::factory()->create(['name' => 'Panci Besar', 'category_id' => $dapur->id]);

    Livewire::test('pages::shop.products')
        ->call('selectCategory', 'fashion')
        ->assertSee('Kemeja Putih')
        ->assertDontSee('Panci Besar');
});

test('the category filter can be opened from the url', function () {
    $fashion = Category::factory()->create(['name' => 'Fashion', 'slug' => 'fashion']);
    $dapur = Category::factory()->create(['name' => 'Dapur', 'slug' => 'dapur']);

    Product::factory()->create(['name' => 'Kemeja Putih', 'category_id' => $fashion->id]);
    Product::factory()->create(['name' => 'Panci Besar', 'category_id' => $dapur->id]);

    $this->get(route('products', ['category' => 'dapur']))
        ->assertOk()
        ->assertSee('Panci Besar')
        ->assertDontSee('Kemeja Putih');
});

test('products can be searched by name', function () {
    Product::factory()->create(['name' => 'Sepatu Lari']);
    Product::factory()->create(['name' => 'Tas Kulit']);

    Livewire::test('pages::shop.products')
        ->set('search', 'sepatu')
        ->assertSee('Sepatu Lari')
        ->assertDontSee('Tas Kulit')
        ->set('search', 'tidak-ada')
        ->assertSee('Produk tidak ditemukan');
});

test('products can be sorted by price', function () {
    Product::factory()->create(['name' => 'Barang Tengah', 'price' => 20000]);
    Product::factory()->create(['name' => 'Barang Murah', 'price' => 10000]);
    Product::factory()->create(['name' => 'Barang Mahal', 'price' => 30000]);

    Livewire::test('pages::shop.products')
        ->set('sort', 'price_asc')
        ->assertSeeInOrder(['Barang Murah', 'Barang Tengah', 'Barang Mahal'])
        ->set('sort', 'price_desc')
        ->assertSeeInOrder(['Barang Mahal', 'Barang Tengah', 'Barang Murah']);
});

test('load more shows twelve more products each time', function () {
    Product::factory()->count(15)->create();

    $component = Livewire::test('pages::shop.products')
        ->assertSee('Muat lebih banyak');

    expect($component->instance()->products)->toHaveCount(12);

    $component->call('loadMore')->assertDontSee('Muat lebih banyak');

    expect($component->instance()->products)->toHaveCount(15);
});

test('the load more button is hidden when everything is already shown', function () {
    Product::factory()->count(5)->create();

    Livewire::test('pages::shop.products')
        ->assertDontSee('Muat lebih banyak');
});

test('the number of visible products cannot be changed from the browser', function () {
    Product::factory()->count(3)->create();

    expect(fn () => Livewire::test('pages::shop.products')->set('perPage', 5000))
        ->toThrow(Exception::class, 'Cannot update locked property');
});
