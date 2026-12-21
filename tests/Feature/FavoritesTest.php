<?php

use App\Enums\UserRole;
use App\Models\Favorite;
use App\Models\Product;
use App\Models\User;
use App\Services\FavoriteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('toggling adds a favorite and toggling again removes it', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $service = app(FavoriteService::class);

    expect($service->toggle($user->id, $product->id))->toBeTrue()
        ->and($service->isFavorite($user->id, $product->id))->toBeTrue()
        ->and(Favorite::count())->toBe(1);

    expect($service->toggle($user->id, $product->id))->toBeFalse()
        ->and(Favorite::count())->toBe(0);
});

test('the same product cannot be stored twice for one user', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    foreach ([1, 2] as $attempt) {
        Favorite::query()->insertOrIgnore([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    expect(Favorite::count())->toBe(1);
});

test('a customer can favorite a product from its page', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['is_active' => true]);

    $this->actingAs($user);

    $component = Livewire::test('pages::shop.product', ['product' => $product]);

    expect($component->instance()->isFavorite)->toBeFalse();

    $component->call('toggleFavorite');

    expect(Favorite::where('user_id', $user->id)->where('product_id', $product->id)->exists())->toBeTrue();

    $component->call('toggleFavorite');

    expect(Favorite::count())->toBe(0);
});

test('a guest is sent to login when favoriting', function () {
    $product = Product::factory()->create(['is_active' => true]);

    Livewire::test('pages::shop.product', ['product' => $product])
        ->call('toggleFavorite')
        ->assertRedirect(route('login'));

    expect(Favorite::count())->toBe(0);
});

test('an admin cannot favorite products', function () {
    $product = Product::factory()->create(['is_active' => true]);

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::shop.product', ['product' => $product])->call('toggleFavorite');

    expect(Favorite::count())->toBe(0);
});

test('the product page shows the favorite button state', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['is_active' => true]);

    $this->actingAs($user)
        ->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('Tambah ke favorit');

    app(FavoriteService::class)->toggle($user->id, $product->id);

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('Hapus dari favorit');
});

test('the favorites page lists only the customers own active favorites', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $service = app(FavoriteService::class);

    $mine = Product::factory()->create(['name' => 'Produk Favorit Saya', 'is_active' => true]);
    $inactive = Product::factory()->create(['name' => 'Produk Nonaktif', 'is_active' => false]);
    $theirs = Product::factory()->create(['name' => 'Produk Orang Lain', 'is_active' => true]);

    $service->toggle($user->id, $mine->id);
    $service->toggle($user->id, $inactive->id);
    $service->toggle($other->id, $theirs->id);

    $this->actingAs($user)
        ->get(route('account.favorites'))
        ->assertOk()
        ->assertSee('Produk Favorit Saya')
        ->assertDontSee('Produk Nonaktif')
        ->assertDontSee('Produk Orang Lain');
});

test('the favorites page shows an empty state', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('account.favorites'))
        ->assertOk()
        ->assertSee('Belum ada favorit');
});

test('a favorite can be removed from the favorites page', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['is_active' => true]);

    app(FavoriteService::class)->toggle($user->id, $product->id);

    $this->actingAs($user);

    Livewire::test('pages::shop.favorites')->call('remove', $product->id);

    expect(Favorite::count())->toBe(0);
});

test('guests and admins cannot open the favorites page', function () {
    $this->get(route('account.favorites'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
        ->get(route('account.favorites'))
        ->assertForbidden();
});

test('the customer sidebar links to the favorites page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('user.dashboard'))
        ->assertOk()
        ->assertSee('Favorit')
        ->assertSee(route('account.favorites'));
});
