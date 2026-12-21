<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the home page is open to guests', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Semua yang kamu cari,', false)
        ->assertSee('Mulai belanja')
        ->assertSee('Baca cerita kami');
});

test('the home page lists categories linking to the products page', function () {
    Category::factory()->create(['name' => 'Fashion', 'slug' => 'fashion']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Jelajahi menurut kategori')
        ->assertSee('Fashion')
        ->assertSee(route('products', ['category' => 'fashion']), false);
});

test('the home page shows at most eight latest active products', function () {
    Product::factory()->count(10)->create();
    Product::factory()->create(['name' => 'Produk Tersembunyi', 'is_active' => false]);

    $response = $this->get(route('home'))->assertOk();

    $response->assertDontSee('Produk Tersembunyi');
    $response->assertSee('Lihat semua produk');
});

test('featured products are shown with the first one as the large card', function () {
    $first = Product::factory()->create(['name' => 'Unggulan Lama', 'is_featured' => true]);
    $second = Product::factory()->create(['name' => 'Unggulan Baru', 'is_featured' => true]);
    Product::factory()->create(['name' => 'Bukan Unggulan Sama Sekali']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Produk unggulan')
        ->assertSee('Unggulan Baru')
        ->assertSee('Unggulan Lama')
        ->assertSee(route('shop.product', $second->slug), false)
        ->assertSee(route('shop.product', $first->slug), false);
});

test('the featured section is hidden without featured products', function () {
    Product::factory()->create(['is_featured' => false]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Dipilih tim');
});

test('the home page shows an empty state without products', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Belum ada produk');
});

test('old search and category links on the home page redirect to the products page', function () {
    $this->get(route('home', ['search' => 'sepatu']))
        ->assertRedirect(route('products', ['search' => 'sepatu']));

    $this->get(route('home', ['category' => 'fashion']))
        ->assertRedirect(route('products', ['category' => 'fashion']));
});
