<?php

use App\Http\Controllers\DashboardRedirectController;
use Illuminate\Support\Facades\Route;

// Toko (terbuka untuk umum)
Route::livewire('/', 'pages::shop.home')->name('home');
Route::livewire('produk', 'pages::shop.products')->name('products');
Route::livewire('faq', 'pages::shop.faq')->name('faq');
Route::livewire('tentang', 'pages::shop.about')->name('about');
Route::livewire('blog', 'pages::shop.blog')->name('blog');
Route::livewire('blog/{slug}', 'pages::shop.article')
    ->where('slug', '[a-z0-9\-]+')
    ->name('blog.show');
Route::livewire('products/{product:slug}', 'pages::shop.product')->name('shop.product');
Route::livewire('cari', 'pages::shop.search')->name('search');
Route::livewire('toko', 'pages::shop.stores')->name('stores');
Route::livewire('toko/{slug}', 'pages::shop.store')
    ->where('slug', '[a-z0-9\-]+')
    ->name('store.show');
Route::livewire('cart', 'pages::shop.cart')
    ->middleware(['auth', 'role:user'])
    ->name('cart');

// Pintu masuk setelah login: dialihkan sesuai role.
Route::get('dashboard', DashboardRedirectController::class)
    ->middleware('auth')
    ->name('dashboard');

// Area Admin
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::livewire('dashboard', 'pages::admin.dashboard')->name('dashboard');

        Route::livewire('products', 'pages::admin.products.index')->name('products.index');
        Route::livewire('products/create', 'pages::admin.products.form')->name('products.create');
        Route::livewire('products/{product}/edit', 'pages::admin.products.form')->name('products.edit');

        Route::livewire('articles', 'pages::admin.articles.index')->name('articles.index');
        Route::livewire('articles/create', 'pages::admin.articles.form')->name('articles.create');
        Route::livewire('articles/{article}/edit', 'pages::admin.articles.form')->name('articles.edit');

        Route::livewire('orders', 'pages::admin.orders.index')->name('orders.index');
        Route::livewire('orders/{order}', 'pages::admin.orders.show')->name('orders.show');

        Route::livewire('users', 'pages::admin.users.index')->name('users.index');
        Route::livewire('users/{user}', 'pages::admin.users.show')->name('users.show');

        Route::livewire('sellers', 'pages::admin.sellers')->name('sellers');
        Route::livewire('affiliates', 'pages::admin.affiliates')->name('affiliates');
        Route::livewire('komisi', 'pages::admin.commissions')->name('commissions');

        Route::livewire('chat', 'pages::admin.chat')->name('chat');
        Route::livewire('categories', 'pages::admin.categories')->name('categories');
        Route::livewire('vouchers', 'pages::admin.vouchers')->name('vouchers');

        Route::livewire('faqs', 'pages::admin.faqs')->name('faqs');
        Route::livewire('langganan-email', 'pages::admin.subscribers')->name('subscribers');

        Route::livewire('pengaturan-toko', 'pages::admin.store-settings')->name('store');
    });

// Area User
Route::middleware(['auth', 'role:user'])->group(function () {
    Route::livewire('checkout', 'pages::shop.checkout')->name('checkout');
    Route::livewire('checkout/selesai/{order}', 'pages::shop.checkout-success')->name('checkout.success');

    Route::livewire('orders', 'pages::shop.orders.index')->name('orders.index');
    Route::livewire('orders/{order}', 'pages::shop.orders.show')->name('orders.show');
    Route::livewire('chat', 'pages::shop.chat')->name('chat');

    Route::livewire('account', 'pages::shop.account.profile')->name('account.profile');
    Route::livewire('account/addresses', 'pages::shop.account.addresses')->name('account.addresses');

    Route::livewire('account/cart', 'pages::shop.account-cart')->name('account.cart');
    Route::livewire('user/dashboard', 'pages::shop.dashboard')->name('user.dashboard');

    Route::livewire('favorit', 'pages::shop.favorites')->name('account.favorites');
    Route::livewire('notifikasi', 'pages::shop.notifications')->name('account.notifications');

    // Pengajuan jadi penjual
    Route::livewire('jadi-penjual', 'pages::shop.seller-apply')->name('seller.apply');

    // Pengajuan jadi affiliate
    Route::livewire('jadi-affiliate', 'pages::shop.affiliate-apply')->name('affiliate.apply');
});

// Area Penjual (pelanggan yang sudah disetujui admin)
Route::middleware(['auth', 'role:user', 'seller'])
    ->prefix('toko-saya')
    ->name('seller.')
    ->group(function () {
        Route::livewire('/', 'pages::seller.dashboard')->name('dashboard');

        Route::livewire('produk', 'pages::seller.products.index')->name('products.index');
        Route::livewire('produk/baru', 'pages::seller.products.form')->name('products.create');
        Route::livewire('produk/{product}/edit', 'pages::seller.products.form')->name('products.edit');

        Route::livewire('pesanan', 'pages::seller.orders.index')->name('orders.index');
        Route::livewire('pesanan/{order}', 'pages::seller.orders.show')->name('orders.show');

        Route::livewire('pengaturan', 'pages::seller.settings')->name('settings');

        Route::livewire('notifikasi', 'pages::seller.notifications')->name('notifications');

        Route::livewire('pesan', 'pages::seller.chat')->name('chat');
    });

// Area Affiliate (pelanggan yang sudah disetujui admin)
Route::middleware(['auth', 'role:user', 'affiliate'])
    ->prefix('affiliate-saya')
    ->name('affiliate.')
    ->group(function () {
        Route::livewire('/', 'pages::affiliate.dashboard')->name('dashboard');
    });

require __DIR__.'/settings.php';
