<?php

use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function settingsSeller(string $state = 'approved'): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => $state])->create();

    return $user->fresh();
}

test('a seller can update their store details', function () {
    $user = settingsSeller();
    $slug = $user->sellerProfile->slug;

    $this->actingAs($user);

    Livewire::test('pages::seller.settings')
        ->set('store_name', 'Toko Baru Sejahtera')
        ->set('phone', '081234567890')
        ->set('description', 'Deskripsi toko yang sudah diperbarui dengan lengkap.')
        ->call('save')
        ->assertHasNoErrors();

    $profile = $user->sellerProfile->fresh();

    expect($profile->store_name)->toBe('Toko Baru Sejahtera')
        ->and($profile->phone)->toBe('081234567890')
        ->and($profile->description)->toBe('Deskripsi toko yang sudah diperbarui dengan lengkap.')
        ->and($profile->slug)->toBe($slug);
});

test('the form starts with the current details', function () {
    $user = settingsSeller();

    $this->actingAs($user);

    Livewire::test('pages::seller.settings')
        ->assertSet('store_name', $user->sellerProfile->store_name)
        ->assertSet('description', $user->sellerProfile->description);
});

test('a seller can keep their own store name', function () {
    $user = settingsSeller();

    $this->actingAs($user);

    Livewire::test('pages::seller.settings')
        ->set('description', 'Deskripsi baru yang cukup panjang untuk toko ini.')
        ->call('save')
        ->assertHasNoErrors();
});

test('the store name cannot be taken from another store', function () {
    $other = settingsSeller();
    $user = settingsSeller();

    $this->actingAs($user);

    Livewire::test('pages::seller.settings')
        ->set('store_name', $other->sellerProfile->store_name)
        ->call('save')
        ->assertHasErrors('store_name');

    expect($user->sellerProfile->fresh()->store_name)->not->toBe($other->sellerProfile->store_name);
});

test('invalid store details are rejected', function (string $field, string $value) {
    $user = settingsSeller();
    $before = $user->sellerProfile->fresh()->store_name;

    $this->actingAs($user);

    Livewire::test('pages::seller.settings')
        ->set($field, $value)
        ->call('save')
        ->assertHasErrors($field);

    expect($user->sellerProfile->fresh()->store_name)->toBe($before);
})->with([
    'empty name' => ['store_name', ''],
    'name too short' => ['store_name', 'ab'],
    'name too long' => ['store_name', str_repeat('a', 61)],
    'bad phone' => ['phone', 'abc'],
    'short description' => ['description', 'pendek'],
]);

test('updating one store never touches another', function () {
    $a = settingsSeller();
    $b = settingsSeller();
    $before = $b->sellerProfile->fresh()->store_name;

    $this->actingAs($a);

    Livewire::test('pages::seller.settings')
        ->set('store_name', 'Nama Milik Penjual A')
        ->call('save');

    expect($b->sellerProfile->fresh()->store_name)->toBe($before);
});

test('a new store name shows on the product page', function () {
    $user = settingsSeller();
    $product = Product::factory()->create([
        'seller_profile_id' => $user->sellerProfile->id,
        'approval_status' => 'approved',
        'is_active' => true,
        'stock' => 5,
    ]);

    $this->actingAs($user);

    Livewire::test('pages::seller.settings')
        ->set('store_name', 'Nama Toko Terbaru')
        ->call('save');

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('Nama Toko Terbaru');
});

test('only approved sellers can open the store settings', function () {
    $this->get(route('seller.settings'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());
    $this->get(route('seller.settings'))->assertForbidden();

    $this->actingAs(settingsSeller('suspended'));
    $this->get(route('seller.settings'))->assertForbidden();

    $this->actingAs(settingsSeller());
    $this->get(route('seller.settings'))->assertOk();
});
