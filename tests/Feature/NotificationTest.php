<?php

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Notifications\BuyerNotification;
use App\Notifications\SellerNotification;
use App\Services\CartService;
use App\Services\ProductApprovalService;
use App\Services\SellerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function notifSeller(): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => 'approved'])->create();

    return $user->fresh();
}

/**
 * Pesanan dari toko penjual (kalau $seller diisi) atau dari toko admin (kalau null).
 */
function notifOrder(?User $seller, ?User $buyer = null): Order
{
    $product = Product::factory()->create(array_filter([
        'seller_profile_id' => $seller?->sellerProfile->id,
        'approval_status' => 'approved',
        'price' => 100000,
        'stock' => 10,
        'is_active' => true,
    ], fn ($value) => $value !== null));

    $buyer ??= User::factory()->create();
    app(CartService::class)->add($buyer, $product, 1);

    return app(PlaceOrder::class)->handle($buyer, [
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ]);
}

// --- Pesanan ---

test('a new order notifies the seller but not the buyer', function () {
    $seller = notifSeller();
    $order = notifOrder($seller);

    $notification = $seller->notifications()->firstOrFail();

    expect($seller->notifications()->count())->toBe(1)
        ->and($notification->type)->toBe(SellerNotification::class)
        ->and($notification->data['message'])->toContain($order->order_number)
        ->and($notification->data['url'])->toBe(route('seller.orders.show', $order, false))
        ->and($order->user->notifications()->count())->toBe(0);
});

test('an order from the admin store notifies nobody', function () {
    $order = notifOrder(null);

    expect($order->user->notifications()->count())->toBe(0);
});

test('a status change made by the seller notifies the buyer', function () {
    $seller = notifSeller();
    $order = notifOrder($seller);

    $this->actingAs($seller);

    Livewire::test('pages::seller.orders.show', ['order' => $order])->call('advance', 'processing');

    $notification = $order->user->notifications()->firstOrFail();

    expect($notification->type)->toBe(BuyerNotification::class)
        ->and($notification->data['message'])->toContain(OrderStatus::Processing->label())
        ->and($notification->data['url'])->toBe(route('orders.show', $order, false))
        ->and($seller->notifications()->count())->toBe(1);
});

test('a buyer who cancels is not notified but the seller is', function () {
    $seller = notifSeller();
    $order = notifOrder($seller);

    $this->actingAs($order->user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])->call('cancelOrder');

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->user->notifications()->count())->toBe(0)
        ->and($seller->notifications()->count())->toBe(2)
        ->and($seller->notifications->pluck('data.title')->all())->toContain('Pesanan dibatalkan');
});

test('the seller is told when the buyer completes the order', function () {
    $seller = notifSeller();
    $order = notifOrder($seller);

    app(UpdateOrderStatus::class)->handle($order, OrderStatus::Processing);
    app(UpdateOrderStatus::class)->handle($order, OrderStatus::Shipped);

    $this->actingAs($order->user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])->call('confirmReceived');

    expect($seller->notifications->pluck('data.title')->all())->toContain('Pesanan selesai');
});

// --- Produk dan toko ---

test('the seller hears about product decisions', function () {
    $seller = notifSeller();
    $product = Product::factory()->create([
        'seller_profile_id' => $seller->sellerProfile->id,
        'approval_status' => 'pending',
        'name' => 'Tas Kulit Asli',
    ]);

    $service = app(ProductApprovalService::class);

    $service->approve($product);
    $service->reject($product->fresh(), 'Foto buram.');

    $messages = implode(' ', $seller->notifications->pluck('data.message')->all());

    expect($seller->notifications()->count())->toBe(2)
        ->and($messages)->toContain('Tas Kulit Asli')
        ->and($messages)->toContain('Foto buram.');
});

test('the owner hears about decisions on their store', function () {
    $user = User::factory()->create();
    $profile = SellerProfile::factory()->for($user)->create();

    $service = app(SellerService::class);

    $service->approve($profile);
    $service->suspend($profile->fresh(), 'Banyak keluhan pembeli.');

    $titles = $user->notifications->pluck('data.title')->all();
    $messages = implode(' ', $user->notifications->pluck('data.message')->all());

    expect($titles)->toContain('Toko aktif')
        ->and($titles)->toContain('Toko ditangguhkan')
        ->and($messages)->toContain('Banyak keluhan pembeli.')
        ->and($user->notifications()->where('type', BuyerNotification::class)->count())->toBe(2);
});

// --- Kotak masuk ---

test('each inbox only lists its own kind of notification', function () {
    $user = User::factory()->create();

    $user->notify(new BuyerNotification('Judul pembeli', 'Pesan untuk pembeli', '/orders/1'));
    $user->notify(new SellerNotification('Judul penjual', 'Pesan untuk penjual', '/toko-saya'));

    $this->actingAs($user);

    Livewire::test('pages::notifications.list', ['audience' => 'buyer'])
        ->assertSee('Pesan untuk pembeli')
        ->assertDontSee('Pesan untuk penjual');

    Livewire::test('pages::notifications.list', ['audience' => 'seller'])
        ->assertSee('Pesan untuk penjual')
        ->assertDontSee('Pesan untuk pembeli');
});

test('opening a notification marks it read and follows its link', function () {
    $user = User::factory()->create();
    $user->notify(new BuyerNotification('Judul', 'Pesan', '/orders/5'));

    $id = $user->notifications()->firstOrFail()->id;

    $this->actingAs($user);

    Livewire::test('pages::notifications.list', ['audience' => 'buyer'])
        ->call('open', $id)
        ->assertRedirect();

    expect($user->unreadNotifications()->count())->toBe(0);
});

test('links that leave the website are never followed', function () {
    $user = User::factory()->create();
    $user->notify(new BuyerNotification('Judul', 'Pesan', 'https://situs-lain.test/jebakan'));

    $id = $user->notifications()->firstOrFail()->id;

    $this->actingAs($user);

    Livewire::test('pages::notifications.list', ['audience' => 'buyer'])
        ->call('open', $id)
        ->assertNoRedirect();
});

test('nobody can open another users notification', function () {
    $owner = User::factory()->create();
    $owner->notify(new BuyerNotification('Rahasia', 'Pesan pribadi', '/orders/9'));

    $id = $owner->notifications()->firstOrFail()->id;

    $this->actingAs(User::factory()->create());

    Livewire::test('pages::notifications.list', ['audience' => 'buyer'])
        ->call('open', $id)
        ->assertNoRedirect();

    expect($owner->unreadNotifications()->count())->toBe(1);
});

test('mark all read only clears the current inbox', function () {
    $user = User::factory()->create();

    $user->notify(new BuyerNotification('Satu', 'Pesan satu', '/a'));
    $user->notify(new BuyerNotification('Dua', 'Pesan dua', '/b'));
    $user->notify(new SellerNotification('Tiga', 'Pesan tiga', '/c'));

    $this->actingAs($user);

    Livewire::test('pages::notifications.list', ['audience' => 'buyer'])->call('markAllRead');

    expect($user->unreadNotifications()->where('type', BuyerNotification::class)->count())->toBe(0)
        ->and($user->unreadNotifications()->where('type', SellerNotification::class)->count())->toBe(1);
});

test('the badge shows how many are unread', function () {
    $user = User::factory()->create();

    foreach (['a', 'b', 'c'] as $suffix) {
        $user->notify(new SellerNotification('Judul '.$suffix, 'Pesan '.$suffix, '/x'));
    }

    $this->actingAs($user);

    Livewire::test('pages::notifications.badge', ['audience' => 'seller'])->assertSee('3');
});

test('the notification pages open for the right people', function () {
    $this->get(route('account.notifications'))->assertRedirect(route('login'));
    $this->get(route('seller.notifications'))->assertRedirect(route('login'));

    $buyer = User::factory()->create();
    $this->actingAs($buyer);
    $this->get(route('account.notifications'))->assertOk();
    $this->get(route('seller.notifications'))->assertForbidden();

    $this->actingAs(notifSeller());
    $this->get(route('seller.notifications'))->assertOk();
});
