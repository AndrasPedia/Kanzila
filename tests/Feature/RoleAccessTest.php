<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

$adminRoutes = [
    'admin.dashboard',
    'admin.products.index',
    'admin.products.create',
    'admin.orders.index',
    'admin.users.index',
    'admin.chat',
    'admin.categories',
    'admin.faqs',
    'admin.articles.index',
    'admin.articles.create',
    'admin.subscribers',
    'admin.store',
    'admin.vouchers',
    'admin.sellers',
];

$customerRoutes = [
    'cart',
    'orders.index',
    'account.profile',
    'account.addresses',
    'user.dashboard',
    'account.cart',
    'account.favorites',
    'seller.apply',
];

test('guests are redirected to login from admin pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with($adminRoutes);

test('regular users cannot open admin pages', function (string $route) {
    $this->actingAs(User::factory()->create());

    $this->get(route($route))->assertForbidden();
})->with($adminRoutes);

test('admins can open admin pages', function (string $route) {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $this->get(route($route))->assertOk();
})->with($adminRoutes);

test('guests are redirected to login from customer pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with([...$customerRoutes, 'checkout']);

test('regular users can open customer pages', function (string $route) {
    $this->actingAs(User::factory()->create());

    $this->get(route($route))->assertOk();
})->with($customerRoutes);

test('admins cannot open customer pages', function (string $route) {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $this->get(route($route))->assertForbidden();
})->with([...$customerRoutes, 'checkout']);

test('the storefront is open to guests', function () {
    $this->get(route('home'))->assertOk();
});

test('registration cannot assign the admin role', function () {
    $this->post('/register', [
        'name' => 'Pendaftar Nakal',
        'email' => 'nakal@example.com',
        'password' => 'S3cure-Pass!word',
        'password_confirmation' => 'S3cure-Pass!word',
        'role' => 'admin',
    ]);

    $user = User::where('email', 'nakal@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::User);
});
