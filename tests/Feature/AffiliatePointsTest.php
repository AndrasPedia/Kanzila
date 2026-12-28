<?php

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\AffiliatePoint;
use App\Models\AffiliateProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Notifications\BuyerNotification;
use App\Services\AffiliateService;
use App\Services\CartService;
use App\Support\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function pointsAffiliate(string $code = 'PROMO10'): User
{
    $user = User::factory()->create();

    AffiliateProfile::factory()->for($user)->state(['status' => 'approved', 'code' => $code])->create();

    return $user->fresh();
}

/**
 * Pesanan yang memakai kode $affiliate (kalau diisi), dari toko penjual atau toko admin.
 */
function pointsOrder(?User $affiliate, bool $fromSeller = false, int $price = 100000, string $buyerName = 'Pembeli Biasa'): Order
{
    $attributes = [
        'approval_status' => 'approved',
        'price' => $price,
        'stock' => 10,
        'is_active' => true,
    ];

    if ($fromSeller) {
        $seller = User::factory()->create();
        $profile = SellerProfile::factory()->for($seller)->state(['status' => 'approved'])->create();
        $attributes['seller_profile_id'] = $profile->id;
    }

    $product = Product::factory()->create($attributes);

    $buyer = User::factory()->create(['name' => $buyerName]);
    app(CartService::class)->add($buyer, $product, 1);

    return app(PlaceOrder::class)->handle($buyer, [
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ], null, $affiliate?->affiliateProfile->code);
}

function pointsComplete(Order $order): Order
{
    $action = app(UpdateOrderStatus::class);

    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed] as $status) {
        $order = $action->handle($order, $status);
    }

    return $order->fresh();
}

beforeEach(function () {
    StoreSettings::put(['referral_discount_rate' => '10', 'affiliate_point_rate' => '5']);
});

// --- Menghitung ---

test('points are a rounded percentage of the total', function () {
    expect(AffiliateService::pointsFor(90000, 5.0))->toBe(4500)
        ->and(AffiliateService::pointsFor(33333, 2.5))->toBe(833)
        ->and(AffiliateService::pointsFor(10, 5.0))->toBe(1)
        ->and(AffiliateService::pointsFor(9, 5.0))->toBe(0)
        ->and(AffiliateService::pointsFor(100000, 0.0))->toBe(0);
});

// --- Memberi poin ---

test('a completed order gives the affiliate points from what the buyer paid', function () {
    $affiliate = pointsAffiliate();
    $order = pointsComplete(pointsOrder($affiliate));

    $point = AffiliatePoint::query()->firstOrFail();

    // Rp 100.000 dikurangi diskon referral 10% = Rp 90.000, lalu 5% = 4.500 poin.
    expect($order->total_amount)->toBe(90000)
        ->and($point->affiliate_profile_id)->toBe($affiliate->affiliateProfile->id)
        ->and($point->order_id)->toBe($order->id)
        ->and($point->order_number)->toBe($order->order_number)
        ->and($point->order_total)->toBe(90000)
        ->and($point->rate)->toBe(5.0)
        ->and($point->points)->toBe(4500);
});

test('the affiliate is told when points arrive', function () {
    $affiliate = pointsAffiliate();
    $order = pointsComplete(pointsOrder($affiliate));

    $notification = $affiliate->notifications()->where('data->title', 'Poin masuk')->firstOrFail();

    expect($notification->type)->toBe(BuyerNotification::class)
        ->and($notification->data['message'])->toContain('4.500')
        ->and($notification->data['message'])->toContain($order->order_number)
        ->and($notification->data['url'])->toBe(route('affiliate.dashboard', [], false));
});

test('orders from seller stores give points too', function () {
    $affiliate = pointsAffiliate();

    pointsComplete(pointsOrder($affiliate, fromSeller: true));

    expect(AffiliatePoint::query()->sum('points'))->toBe(4500);
});

test('no points before the order is completed or when it is cancelled', function () {
    $affiliate = pointsAffiliate();

    $shipped = pointsOrder($affiliate);
    $action = app(UpdateOrderStatus::class);
    $action->handle($shipped, OrderStatus::Processing);
    $action->handle($shipped, OrderStatus::Shipped);

    $cancelled = pointsOrder($affiliate);
    $action->handle($cancelled, OrderStatus::Cancelled);

    expect(AffiliatePoint::count())->toBe(0)
        ->and($affiliate->notifications()->where('data->title', 'Poin masuk')->count())->toBe(0);
});

test('orders without a code give no points', function () {
    pointsAffiliate();

    pointsComplete(pointsOrder(null));

    expect(AffiliatePoint::count())->toBe(0);
});

test('a zero rate gives no points and no notification', function () {
    StoreSettings::put(['affiliate_point_rate' => '0']);

    $affiliate = pointsAffiliate();

    pointsComplete(pointsOrder($affiliate));

    expect(AffiliatePoint::count())->toBe(0)
        ->and($affiliate->notifications()->where('data->title', 'Poin masuk')->count())->toBe(0);
});

test('an order never gives points twice', function () {
    $affiliate = pointsAffiliate();
    $order = pointsComplete(pointsOrder($affiliate));

    $service = app(AffiliateService::class);
    $service->awardPoints($order);
    $service->awardPoints($order);

    expect(AffiliatePoint::count())->toBe(1)
        ->and($affiliate->notifications()->where('data->title', 'Poin masuk')->count())->toBe(1);
});

test('a later rate change does not touch points already given', function () {
    $affiliate = pointsAffiliate();

    pointsComplete(pointsOrder($affiliate));

    StoreSettings::put(['affiliate_point_rate' => '10']);

    pointsComplete(pointsOrder($affiliate));

    expect(AffiliatePoint::query()->orderBy('id')->pluck('points')->all())->toBe([4500, 9000])
        ->and(AffiliatePoint::query()->orderBy('id')->pluck('rate')->all())->toBe([5.0, 10.0]);
});

test('a suspended affiliate earns nothing until reinstated', function () {
    $affiliate = pointsAffiliate();
    $profile = $affiliate->affiliateProfile;

    $order = pointsOrder($affiliate);

    $profile->forceFill(['status' => 'suspended'])->save();
    pointsComplete($order);

    expect(AffiliatePoint::count())->toBe(0);

    $profile->forceFill(['status' => 'approved'])->save();
    pointsComplete(pointsOrder($affiliate));

    expect(AffiliatePoint::count())->toBe(1);
});

// --- Dashboard affiliate ---

test('the dashboard shows points, orders and history', function () {
    $affiliate = pointsAffiliate();
    $done = pointsComplete(pointsOrder($affiliate));
    $waiting = pointsOrder($affiliate);

    $this->actingAs($affiliate);

    $component = Livewire::test('pages::affiliate.dashboard')
        ->assertSee('4.500')
        ->assertSee($done->order_number)
        ->assertSee($waiting->order_number);

    $stats = $component->instance()->stats;

    expect($stats['pointsTotal'])->toBe(4500)
        ->and($stats['pointsMonth'])->toBe(4500)
        ->and($stats['orders'])->toBe(2)
        ->and($stats['waiting'])->toBe(1);
});

test('the dashboard shows only your own points and never the buyer', function () {
    $mine = pointsAffiliate('PROMO10');
    $other = pointsAffiliate('LAIN1234');

    $own = pointsComplete(pointsOrder($mine, buyerName: 'Pembeli Rahasia'));
    $notMine = pointsComplete(pointsOrder($other, price: 200000));

    $this->actingAs($mine);

    Livewire::test('pages::affiliate.dashboard')
        ->assertSee($own->order_number)
        ->assertDontSee($notMine->order_number)
        ->assertDontSee('Pembeli Rahasia')
        ->assertDontSee('9.000');
});

// --- Admin ---

test('the admin sees points per affiliate and in total', function () {
    $affiliate = pointsAffiliate();

    pointsComplete(pointsOrder($affiliate));

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $component = Livewire::test('pages::admin.affiliates')
        ->set('status', 'all')
        ->assertSee('Total poin dibagikan')
        ->assertSee('4.500');

    expect($component->instance()->totalPoints)->toBe(4500)
        ->and($component->instance()->stats['points'][$affiliate->affiliateProfile->id])->toBe(4500)
        ->and($component->instance()->stats['orders'][$affiliate->affiliateProfile->id])->toBe(1);
});
