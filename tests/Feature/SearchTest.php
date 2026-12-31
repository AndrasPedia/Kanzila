<?php

use App\Models\SellerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('finds approved stores by name from the search page', function () {
    SellerProfile::factory()->approved()->create(['store_name' => 'Toko Mawar Biru', 'slug' => 'toko-mawar-biru']);
    SellerProfile::factory()->approved()->create(['store_name' => 'Toko Kopi Pagi', 'slug' => 'toko-kopi-pagi']);
    SellerProfile::factory()->create(['store_name' => 'Toko Mawar Menunggu', 'slug' => 'toko-mawar-menunggu']);

    $this->get(route('search', ['search' => 'Mawar']))
        ->assertOk()
        ->assertSee('Toko Mawar Biru')
        ->assertSee(route('store.show', 'toko-mawar-biru'))
        ->assertDontSee('Toko Kopi Pagi')
        ->assertDontSee('Toko Mawar Menunggu');
});

it('asks for a keyword when the search is empty and says so when nothing matches', function () {
    Livewire::test('pages::shop.search')
        ->assertSee('Cari produk atau toko');

    Livewire::test('pages::shop.search')
        ->set('search', 'zzzxxyy')
        ->assertSee('Tidak ada hasil');
});
