<?php

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\StoreReview;
use App\Models\User;
use App\Services\CartService;
use App\Services\StoreReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function storeReviewSeller(): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => 'approved'])->create();

    return $user->fresh();
}

/**
 * Pesanan dari toko penjual, dibuat lewat checkout sungguhan.
 */
function storeReviewOrder(User $seller, ?User $buyer = null, bool $complete = true): Order
{
    $product = Product::factory()->create([
        'seller_profile_id' => $seller->sellerProfile->id,
        'approval_status' => 'approved',
        'price' => 100000,
        'stock' => 10,
        'is_active' => true,
    ]);

    $buyer ??= User::factory()->create();
    app(CartService::class)->add($buyer, $product, 1);

    $order = app(PlaceOrder::class)->handle($buyer, [
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ]);

    if ($complete) {
        foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed] as $status) {
            app(UpdateOrderStatus::class)->handle($order, $status);
        }
    }

    return $order->fresh();
}

// --- Memberi ulasan ---

test('a buyer can review the store of a completed order', function () {
    $seller = storeReviewSeller();
    $order = storeReviewOrder($seller);

    $this->actingAs($order->user);

    Livewire::test('pages::shop.orders.store-review', ['order' => $order])
        ->call('open')
        ->set('rating', 5)
        ->set('comment', 'Pengiriman cepat dan ramah.')
        ->call('submit')
        ->assertHasNoErrors();

    $review = StoreReview::firstOrFail();

    expect($review->rating)->toBe(5)
        ->and($review->comment)->toBe('Pengiriman cepat dan ramah.')
        ->and($review->seller_profile_id)->toBe($seller->sellerProfile->id)
        ->and($review->user_id)->toBe($order->user_id)
        ->and($review->order_id)->toBe($order->id);
});

test('reviewing the same order again updates the review', function () {
    $order = storeReviewOrder(storeReviewSeller());

    $this->actingAs($order->user);

    $component = Livewire::test('pages::shop.orders.store-review', ['order' => $order])
        ->set('rating', 2)
        ->call('submit');

    $component->call('open')->set('rating', 4)->set('comment', 'Ternyata bagus.')->call('submit');

    expect(StoreReview::count())->toBe(1)
        ->and(StoreReview::firstOrFail()->rating)->toBe(4);
});

test('the rating must be between one and five', function (int $rating) {
    $order = storeReviewOrder(storeReviewSeller());

    $this->actingAs($order->user);

    Livewire::test('pages::shop.orders.store-review', ['order' => $order])
        ->set('rating', $rating)
        ->call('submit')
        ->assertHasErrors('rating');

    expect(StoreReview::count())->toBe(0);
})->with([0, 6]);

test('an unfinished order cannot be reviewed', function () {
    $order = storeReviewOrder(storeReviewSeller(), complete: false);

    $this->actingAs($order->user);

    Livewire::test('pages::shop.orders.store-review', ['order' => $order])
        ->set('rating', 5)
        ->call('submit');

    expect(StoreReview::count())->toBe(0);
});

test('an order from the admin store has no store review', function () {
    $product = Product::factory()->create(['stock' => 5, 'is_active' => true]);
    $buyer = User::factory()->create();
    app(CartService::class)->add($buyer, $product, 1);

    $order = app(PlaceOrder::class)->handle($buyer, [
        'recipient_name' => 'Budi',
        'phone' => '081200000000',
        'shipping_address' => 'Jl. Kenanga 1',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ]);

    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed] as $status) {
        app(UpdateOrderStatus::class)->handle($order, $status);
    }

    expect(fn () => app(StoreReviewService::class)->submit($buyer->id, $order->fresh(), 5, null))
        ->toThrow(InvalidArgumentException::class);
});

test('only the buyer of the order can open its review box', function () {
    $order = storeReviewOrder(storeReviewSeller());

    $this->actingAs(User::factory()->create());

    Livewire::test('pages::shop.orders.store-review', ['order' => $order])->assertStatus(404);
});

test('the order page offers the store review for a completed order', function () {
    $seller = storeReviewSeller();
    $order = storeReviewOrder($seller);

    $this->actingAs($order->user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])
        ->assertSee('Ulasan toko')
        ->assertSee($seller->sellerProfile->store_name);
});

// --- Rating dan tampilan ---

test('the rating is the average of all reviews', function () {
    $seller = storeReviewSeller();
    $service = app(StoreReviewService::class);

    expect($service->summary($seller->sellerProfile))->toBe(['average' => 0.0, 'count' => 0]);

    $one = storeReviewOrder($seller);
    $two = storeReviewOrder($seller);

    $service->submit($one->user_id, $one, 5, null);
    $service->submit($two->user_id, $two, 4, null);

    expect($service->summary($seller->sellerProfile))->toBe(['average' => 4.5, 'count' => 2]);
});

test('the store page shows the rating and reviews with first names only', function () {
    $seller = storeReviewSeller();
    $buyer = User::factory()->create(['name' => 'Budi Santoso']);
    $order = storeReviewOrder($seller, $buyer);

    app(StoreReviewService::class)->submit($buyer->id, $order, 5, 'Pengiriman cepat sekali.');

    Livewire::test('pages::shop.store', ['slug' => $seller->sellerProfile->slug])
        ->assertSee('5.0')
        ->assertSee('1 ulasan')
        ->assertSee('Pengiriman cepat sekali.')
        ->assertSee('Budi')
        ->assertDontSee('Santoso')
        ->assertDontSee($buyer->email);
});

test('reviews of another store are not shown', function () {
    $a = storeReviewSeller();
    $b = storeReviewSeller();

    $orderB = storeReviewOrder($b);
    app(StoreReviewService::class)->submit($orderB->user_id, $orderB, 1, 'Ulasan untuk toko B.');

    Livewire::test('pages::shop.store', ['slug' => $a->sellerProfile->slug])
        ->assertDontSee('Ulasan untuk toko B.')
        ->assertSee('Belum ada ulasan');
});

test('the product page shows the store rating', function () {
    $seller = storeReviewSeller();
    $service = app(StoreReviewService::class);

    $one = storeReviewOrder($seller);
    $two = storeReviewOrder($seller);
    $service->submit($one->user_id, $one, 5, null);
    $service->submit($two->user_id, $two, 4, null);

    $product = Product::factory()->create([
        'seller_profile_id' => $seller->sellerProfile->id,
        'approval_status' => 'approved',
        'is_active' => true,
        'stock' => 5,
    ]);

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('4.5 (2)');
});
