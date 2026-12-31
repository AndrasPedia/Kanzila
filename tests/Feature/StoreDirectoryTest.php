<?php

use App\Models\SellerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('lists only approved stores and links to each store page', function () {
    SellerProfile::factory()->approved()->create(['store_name' => 'Toko Mawar Biru', 'slug' => 'toko-mawar-biru']);
    SellerProfile::factory()->create(['store_name' => 'Toko Menunggu', 'slug' => 'toko-menunggu']);
    SellerProfile::factory()->suspended()->create(['store_name' => 'Toko Ditangguhkan', 'slug' => 'toko-ditangguhkan']);

    $this->get(route('stores'))
        ->assertOk()
        ->assertSee('Toko Mawar Biru')
        ->assertSee(route('store.show', 'toko-mawar-biru'))
        ->assertDontSee('Toko Menunggu')
        ->assertDontSee('Toko Ditangguhkan');
});

it('searches stores by name', function () {
    SellerProfile::factory()->approved()->create(['store_name' => 'Toko Mawar Biru', 'slug' => 'toko-mawar-biru']);
    SellerProfile::factory()->approved()->create(['store_name' => 'Toko Kopi Pagi', 'slug' => 'toko-kopi-pagi']);

    Livewire::test('pages::shop.stores')
        ->set('search', 'Mawar')
        ->assertSee('Toko Mawar Biru')
        ->assertDontSee('Toko Kopi Pagi');
});
