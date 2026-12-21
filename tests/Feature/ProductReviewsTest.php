<?php

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\CartService;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Buat pesanan berisi produk ini dan majukan statusnya sampai $until.
 */
function reviewOrder(User $user, Product $product, OrderStatus $until = OrderStatus::Completed): Order
{
    app(CartService::class)->add($user, $product, 1);

    $order = app(PlaceOrder::class)->handle($user, [
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ]);

    $path = [OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed];

    foreach ($path as $status) {
        if ($until === OrderStatus::Pending) {
            break;
        }

        app(UpdateOrderStatus::class)->handle($order, $status);

        if ($status === $until) {
            break;
        }
    }

    return $order->fresh();
}

function reviewProduct(): Product
{
    return Product::factory()->create(['stock' => 20, 'is_active' => true]);
}

test('only customers with a completed order can review', function () {
    $user = User::factory()->create();
    $product = reviewProduct();
    $service = app(ReviewService::class);

    expect($service->canReview($user->id, $product->id))->toBeFalse();

    reviewOrder($user, $product, OrderStatus::Pending);

    expect($service->canReview($user->id, $product->id))->toBeFalse();

    $other = User::factory()->create();
    reviewOrder($other, $product);

    expect($service->canReview($other->id, $product->id))->toBeTrue();
});

test('a completed order for another product does not allow a review', function () {
    $user = User::factory()->create();
    reviewOrder($user, reviewProduct());

    expect(app(ReviewService::class)->canReview($user->id, reviewProduct()->id))->toBeFalse();
});

test('submitting twice updates the same review', function () {
    $user = User::factory()->create();
    $product = reviewProduct();
    reviewOrder($user, $product);

    $service = app(ReviewService::class);
    $service->submit($user->id, $product->id, 3, 'Lumayan');
    $service->submit($user->id, $product->id, 5, 'Ternyata bagus');

    expect(Review::count())->toBe(1)
        ->and(Review::first()->rating)->toBe(5)
        ->and(Review::first()->comment)->toBe('Ternyata bagus');
});

test('a review is refused without a completed order', function () {
    $user = User::factory()->create();
    $product = reviewProduct();

    expect(fn () => app(ReviewService::class)->submit($user->id, $product->id, 5, null))
        ->toThrow(InvalidArgumentException::class);

    expect(Review::count())->toBe(0);
});

test('the summary counts reviews and averages the rating', function () {
    $product = reviewProduct();
    $service = app(ReviewService::class);

    foreach ([5, 4] as $rating) {
        $user = User::factory()->create();
        reviewOrder($user, $product);
        $service->submit($user->id, $product->id, $rating, null);
    }

    expect($service->summary($product->id))->toBe(['count' => 2, 'average' => 4.5]);
});

test('a customer can submit a review from the product page', function () {
    $user = User::factory()->create();
    $product = reviewProduct();
    reviewOrder($user, $product);

    $this->actingAs($user);

    Livewire::test('pages::shop.product', ['product' => $product])
        ->set('rating', 4)
        ->set('comment', 'Barangnya bagus')
        ->call('submitReview')
        ->assertHasNoErrors();

    $review = Review::firstOrFail();

    expect($review->user_id)->toBe($user->id)
        ->and($review->product_id)->toBe($product->id)
        ->and($review->rating)->toBe(4)
        ->and($review->comment)->toBe('Barangnya bagus');
});

test('the form is prefilled with the existing review', function () {
    $user = User::factory()->create();
    $product = reviewProduct();
    reviewOrder($user, $product);
    app(ReviewService::class)->submit($user->id, $product->id, 2, 'Biasa saja');

    $this->actingAs($user);

    Livewire::test('pages::shop.product', ['product' => $product])
        ->assertSet('rating', 2)
        ->assertSet('comment', 'Biasa saja');
});

test('the rating must be between one and five', function () {
    $user = User::factory()->create();
    $product = reviewProduct();
    reviewOrder($user, $product);

    $this->actingAs($user);

    foreach ([0, 6] as $invalid) {
        Livewire::test('pages::shop.product', ['product' => $product])
            ->set('rating', $invalid)
            ->call('submitReview')
            ->assertHasErrors('rating');
    }

    expect(Review::count())->toBe(0);
});

test('a customer without a completed order cannot submit through the page', function () {
    $user = User::factory()->create();
    $product = reviewProduct();

    $this->actingAs($user);

    Livewire::test('pages::shop.product', ['product' => $product])
        ->set('rating', 5)
        ->call('submitReview');

    expect(Review::count())->toBe(0);

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('Kamu bisa menulis ulasan setelah pesanan produk ini berstatus Selesai.')
        ->assertDontSee('Kirim ulasan');
});

test('a guest is sent to login and an admin is refused', function () {
    $product = reviewProduct();

    Livewire::test('pages::shop.product', ['product' => $product])
        ->set('rating', 5)
        ->call('submitReview')
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::shop.product', ['product' => $product])
        ->set('rating', 5)
        ->call('submitReview');

    expect(Review::count())->toBe(0);
});

test('the product page lists reviews with a masked reviewer name', function () {
    $user = User::factory()->create(['name' => 'Siti Aminah']);
    $product = reviewProduct();
    reviewOrder($user, $product);
    app(ReviewService::class)->submit($user->id, $product->id, 5, 'Kualitas mantap');

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('Ulasan pelanggan')
        ->assertSee('Siti A.')
        ->assertDontSee('Aminah')
        ->assertSee('Kualitas mantap')
        ->assertSee('1 ulasan');
});

test('a product without reviews says so', function () {
    $this->get(route('shop.product', reviewProduct()->slug))
        ->assertOk()
        ->assertSee('Belum ada ulasan');
});

test('the review link appears only on completed orders', function () {
    $user = User::factory()->create();
    $product = reviewProduct();

    $pending = reviewOrder($user, $product, OrderStatus::Pending);

    $this->actingAs($user)
        ->get(route('orders.show', $pending))
        ->assertOk()
        ->assertDontSee('Beri ulasan');

    $done = reviewOrder($user, $product);

    $this->get(route('orders.show', $done))
        ->assertOk()
        ->assertSee('Beri ulasan');
});

test('more reviews load on demand', function () {
    $product = reviewProduct();

    foreach (range(1, 7) as $i) {
        $user = User::factory()->create();
        reviewOrder($user, $product);
        app(ReviewService::class)->submit($user->id, $product->id, 5, "Ulasan nomor {$i}");
    }

    $component = Livewire::test('pages::shop.product', ['product' => $product]);

    expect($component->instance()->reviews)->toHaveCount(5);

    $component->call('showMoreReviews');

    expect($component->instance()->reviews)->toHaveCount(7);
});
test('a customer can review a product from the order tracking page', function () {
    $user = User::factory()->create();
    $product = reviewProduct();
    $order = reviewOrder($user, $product);

    $this->actingAs($user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])
        ->call('openReview', $product->id)
        ->set('rating', 5)
        ->set('comment', 'Mantap sekali')
        ->call('submitReview')
        ->assertHasNoErrors();

    $review = Review::firstOrFail();

    expect($review->user_id)->toBe($user->id)
        ->and($review->product_id)->toBe($product->id)
        ->and($review->rating)->toBe(5)
        ->and($review->comment)->toBe('Mantap sekali');
});

test('opening the review modal prefills an existing review', function () {
    $user = User::factory()->create();
    $product = reviewProduct();
    $order = reviewOrder($user, $product);
    app(ReviewService::class)->submit($user->id, $product->id, 3, 'Cukup');

    $this->actingAs($user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])
        ->call('openReview', $product->id)
        ->assertSet('rating', 3)
        ->assertSet('comment', 'Cukup');

    $this->get(route('orders.show', $order))->assertSee('Ubah ulasan');
});

test('a product that is not in this order cannot be reviewed from it', function () {
    $user = User::factory()->create();
    $inOrder = reviewProduct();
    $outside = reviewProduct();

    $order = reviewOrder($user, $inOrder);
    reviewOrder($user, $outside);

    $this->actingAs($user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])
        ->call('openReview', $outside->id)
        ->set('rating', 5)
        ->call('submitReview');

    expect(Review::count())->toBe(0);
});

test('an order that is not completed cannot be reviewed from the tracking page', function () {
    $user = User::factory()->create();
    $product = reviewProduct();
    $order = reviewOrder($user, $product, OrderStatus::Shipped);

    $this->actingAs($user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])
        ->call('openReview', $product->id)
        ->set('rating', 5)
        ->call('submitReview');

    expect(Review::count())->toBe(0);
});

test('the rating is validated in the order review modal', function () {
    $user = User::factory()->create();
    $product = reviewProduct();
    $order = reviewOrder($user, $product);

    $this->actingAs($user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])
        ->call('openReview', $product->id)
        ->set('rating', 0)
        ->call('submitReview')
        ->assertHasErrors('rating');

    expect(Review::count())->toBe(0);
});
