<?php

use App\Actions\Orders\PlaceOrder;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $attributes
 */
function discountProduct(array $attributes = []): Product
{
    return Product::factory()->create(array_merge([
        'price' => 100000,
        'stock' => 20,
        'is_active' => true,
        'discount_type' => 'percent',
        'discount_value' => 20,
    ], $attributes));
}

/**
 * @return array<string, string|null>
 */
function discountShipping(): array
{
    return [
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ];
}

/**
 * Isi form produk admin dengan data valid, lalu timpa sesuai kebutuhan.
 *
 * @param  array<string, string>  $overrides
 */
function fillDiscountForm(mixed $component, array $overrides = []): mixed
{
    $values = array_merge([
        'name' => 'Tas Diskon',
        'category_id' => (string) Category::factory()->create()->id,
        'price' => '100000',
        'stock' => '5',
    ], $overrides);

    foreach ($values as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

// --- Perhitungan harga ---

test('a percent discount lowers the price and shows a percent label', function () {
    $product = discountProduct();

    expect($product->hasDiscount())->toBeTrue()
        ->and($product->discountAmount())->toBe(20000)
        ->and($product->effectivePrice())->toBe(80000)
        ->and($product->discountLabel())->toBe('-20%');
});

test('a fixed discount lowers the price by that amount', function () {
    $product = discountProduct(['discount_type' => 'fixed', 'discount_value' => 15000]);

    expect($product->effectivePrice())->toBe(85000)
        ->and($product->discountLabel())->toBe('-15%');
});

test('a product without a discount keeps its price', function () {
    $product = discountProduct(['discount_type' => null, 'discount_value' => null]);

    expect($product->hasDiscount())->toBeFalse()
        ->and($product->effectivePrice())->toBe(100000)
        ->and($product->discountLabel())->toBeNull();
});

test('percent discounts round the cut down to whole rupiah', function () {
    $product = discountProduct(['price' => 99999]);

    // 99999 x 20% = 19999,8 -> potongan 19999
    expect($product->effectivePrice())->toBe(80000);
});

test('a discount can never make the price zero', function () {
    $product = discountProduct(['discount_type' => 'fixed', 'discount_value' => 500000]);

    expect($product->effectivePrice())->toBe(1);
});

test('a discount only applies inside its date range, counted in WIB', function () {
    $product = discountProduct(['discount_starts_on' => '2026-12-15', 'discount_ends_on' => '2026-12-16']);

    $this->travelTo(Carbon::parse('2026-12-14 23:30', 'Asia/Jakarta'));
    expect($product->hasDiscount())->toBeFalse();

    // 00:30 WIB tanggal 15 masih 17:30 UTC tanggal 14, tetapi di WIB diskon sudah mulai.
    $this->travelTo(Carbon::parse('2026-12-15 00:30', 'Asia/Jakarta'));
    expect($product->hasDiscount())->toBeTrue();

    $this->travelTo(Carbon::parse('2026-12-16 23:59', 'Asia/Jakarta'));
    expect($product->hasDiscount())->toBeTrue();

    $this->travelTo(Carbon::parse('2026-12-17 00:01', 'Asia/Jakarta'));
    expect($product->hasDiscount())->toBeFalse();
});

test('a discount without dates is always active', function () {
    $product = discountProduct();

    $this->travelTo(Carbon::parse('2030-01-01 10:00', 'Asia/Jakarta'));

    expect($product->hasDiscount())->toBeTrue();
});

test('sorting by effective price counts only active discounts', function () {
    $discounted = discountProduct(['price' => 100000, 'discount_value' => 50]);
    $plain = Product::factory()->create(['price' => 70000]);
    $expired = discountProduct([
        'price' => 40000,
        'discount_value' => 90,
        'discount_starts_on' => '2020-01-01',
        'discount_ends_on' => '2020-01-02',
    ]);

    expect(Product::query()->orderByEffectivePrice('asc')->pluck('id')->all())
        ->toBe([$expired->id, $discounted->id, $plain->id]);

    expect(Product::query()->orderByEffectivePrice('desc')->pluck('id')->all())
        ->toBe([$plain->id, $discounted->id, $expired->id]);
});

// --- Keranjang dan pesanan ---

test('the cart subtotal uses the discounted price', function () {
    $user = User::factory()->create();
    $product = discountProduct();

    app(CartService::class)->add($user, $product, 2);

    $item = app(CartService::class)->items($user)->first();

    expect($item->subtotal())->toBe(160000);
});

test('the cart goes back to the full price once the discount ends', function () {
    $user = User::factory()->create();
    $product = discountProduct(['discount_ends_on' => '2026-12-15']);

    $this->travelTo(Carbon::parse('2026-12-15 10:00', 'Asia/Jakarta'));
    app(CartService::class)->add($user, $product, 2);

    expect(app(CartService::class)->items($user)->first()->subtotal())->toBe(160000);

    $this->travelTo(Carbon::parse('2026-12-16 10:00', 'Asia/Jakarta'));

    expect(app(CartService::class)->items($user)->first()->subtotal())->toBe(200000);
});

test('an order records the discounted price and keeps it afterwards', function () {
    $user = User::factory()->create();
    $product = discountProduct(['discount_ends_on' => '2026-12-15']);

    $this->travelTo(Carbon::parse('2026-12-15 10:00', 'Asia/Jakarta'));
    app(CartService::class)->add($user, $product, 2);

    $order = app(PlaceOrder::class)->handle($user, discountShipping());

    expect($order->total_amount)->toBe(160000)
        ->and($order->items()->first()->price)->toBe(80000);

    $this->travelTo(Carbon::parse('2026-12-20 10:00', 'Asia/Jakarta'));

    expect($order->fresh()->items()->first()->price)->toBe(80000)
        ->and($order->fresh()->total_amount)->toBe(160000);
});

test('an order placed after the discount ended uses the full price', function () {
    $user = User::factory()->create();
    $product = discountProduct(['discount_ends_on' => '2026-12-15']);

    $this->travelTo(Carbon::parse('2026-12-15 10:00', 'Asia/Jakarta'));
    app(CartService::class)->add($user, $product, 1);

    $this->travelTo(Carbon::parse('2026-12-16 10:00', 'Asia/Jakarta'));
    $order = app(PlaceOrder::class)->handle($user, discountShipping());

    expect($order->total_amount)->toBe(100000);
});

// --- Tampilan ---

test('the product page shows the old price, the new price and a badge', function () {
    $product = discountProduct();

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertSee('-20%')
        ->assertSee(Rupiah::format(80000))
        ->assertSee(Rupiah::format(100000));
});

test('the product list shows the discount badge', function () {
    discountProduct();

    $this->get(route('products'))
        ->assertOk()
        ->assertSee('-20%')
        ->assertSee(Rupiah::format(80000));
});

test('a product without a discount shows no badge', function () {
    $product = discountProduct(['discount_type' => null, 'discount_value' => null]);

    $this->get(route('shop.product', $product->slug))
        ->assertOk()
        ->assertDontSee('line-through');
});

// --- Form admin ---

test('an admin can save a percent discount with dates', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    fillDiscountForm(Livewire::test('pages::admin.products.form'), [
        'discount_type' => 'percent',
        'discount_value' => '25',
        'discount_starts_on' => '2026-12-20',
        'discount_ends_on' => '2026-12-25',
    ])->call('save')->assertHasNoErrors();

    $product = Product::where('name', 'Tas Diskon')->firstOrFail();

    expect($product->discount_type)->toBe('percent')
        ->and($product->discount_value)->toBe(25)
        ->and($product->discount_starts_on)->toStartWith('2026-12-20')
        ->and($product->discount_ends_on)->toStartWith('2026-12-25');
});

test('the form shows the price after discount as a preview', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $component = fillDiscountForm(Livewire::test('pages::admin.products.form'), [
        'discount_type' => 'percent',
        'discount_value' => '20',
    ]);

    expect($component->instance()->previewPrice())->toBe(80000);
});

test('the form loads and clears an existing discount', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $product = discountProduct(['discount_starts_on' => '2026-12-20', 'discount_ends_on' => '2026-12-25']);

    $component = Livewire::test('pages::admin.products.form', ['product' => $product])
        ->assertSet('discount_type', 'percent')
        ->assertSet('discount_value', '20')
        ->assertSet('discount_starts_on', '2026-12-20')
        ->assertSet('discount_ends_on', '2026-12-25');

    $component->set('discount_type', '')->call('save')->assertHasNoErrors();

    $product->refresh();

    expect($product->discount_type)->toBeNull()
        ->and($product->discount_value)->toBeNull()
        ->and($product->discount_starts_on)->toBeNull()
        ->and($product->discount_ends_on)->toBeNull();
});

test('invalid discount input is rejected', function (array $input, string $errorField) {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    fillDiscountForm(Livewire::test('pages::admin.products.form'), $input)
        ->call('save')
        ->assertHasErrors($errorField);

    expect(Product::count())->toBe(0);
})->with([
    'type without a value' => [['discount_type' => 'percent', 'discount_value' => ''], 'discount_value'],
    'zero value' => [['discount_type' => 'percent', 'discount_value' => '0'], 'discount_value'],
    'percent above 90' => [['discount_type' => 'percent', 'discount_value' => '95'], 'discount_value'],
    'fixed not below price' => [['discount_type' => 'fixed', 'discount_value' => '100000'], 'discount_value'],
    'unknown type' => [['discount_type' => 'abc', 'discount_value' => '10'], 'discount_type'],
    'end before start' => [['discount_type' => 'percent', 'discount_value' => '10', 'discount_starts_on' => '2026-12-25', 'discount_ends_on' => '2026-12-20'], 'discount_ends_on'],
    'bad start format' => [['discount_type' => 'percent', 'discount_value' => '10', 'discount_starts_on' => '20/12/2026'], 'discount_starts_on'],
]);
