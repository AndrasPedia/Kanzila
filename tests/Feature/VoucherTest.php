<?php

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\VoucherException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\CartService;
use App\Services\VoucherService;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $attributes
 */
function voucherFixture(array $attributes = []): Voucher
{
    return Voucher::create(array_merge([
        'code' => 'HEMAT10',
        'type' => 'percent',
        'value' => 10,
        'min_purchase' => 0,
        'is_active' => true,
    ], $attributes));
}

/**
 * @return array<string, string|null>
 */
function voucherShippingData(): array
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

function voucherUserWithCart(int $price = 100000, int $quantity = 2): User
{
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => $price, 'stock' => 20, 'is_active' => true]);

    app(CartService::class)->add($user, $product, $quantity);

    return $user;
}

/**
 * @param  array<string, string>  $overrides
 */
function fillVoucherForm(mixed $component, array $overrides = []): mixed
{
    $values = array_merge([
        'code' => 'baru50',
        'type' => 'percent',
        'value' => '10',
        'min_purchase' => '0',
    ], $overrides);

    foreach ($values as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

// --- Perhitungan potongan ---

test('a percent voucher takes a share of the subtotal', function () {
    expect(voucherFixture()->discountFor(200000))->toBe(20000);
});

test('a percent voucher respects the maximum discount', function () {
    expect(voucherFixture(['max_discount' => 15000])->discountFor(200000))->toBe(15000);
});

test('a fixed voucher takes the stated amount', function () {
    expect(voucherFixture(['type' => 'fixed', 'value' => 30000])->discountFor(200000))->toBe(30000);
});

test('a voucher never makes the total zero', function () {
    expect(voucherFixture(['type' => 'fixed', 'value' => 500000])->discountFor(200000))->toBe(199999);
});

// --- Validasi voucher ---

test('a code is found regardless of case', function () {
    voucherFixture();

    $voucher = app(VoucherService::class)->resolve('hemat10', User::factory()->create(), 100000);

    expect($voucher->code)->toBe('HEMAT10');
});

test('an unknown code is rejected', function () {
    expect(fn () => app(VoucherService::class)->resolve('NOPE', User::factory()->create(), 100000))
        ->toThrow(VoucherException::class, 'Kode voucher tidak ditemukan.');
});

test('resolve rejects vouchers that cannot be used', function (array $attributes, int $subtotal, string $message) {
    voucherFixture($attributes);

    expect(fn () => app(VoucherService::class)->resolve('hemat10', User::factory()->create(), $subtotal))
        ->toThrow(VoucherException::class, $message);
})->with([
    'inactive' => [['is_active' => false], 100000, 'sudah tidak aktif'],
    'not started' => [['starts_on' => '2999-01-01'], 100000, 'belum berlaku'],
    'ended' => [['ends_on' => '2020-01-01'], 100000, 'sudah berakhir'],
    'below minimum purchase' => [['min_purchase' => 200000], 100000, 'Minimal belanja'],
]);

test('a voucher is valid on its last day, counted in WIB', function () {
    voucherFixture(['ends_on' => '2026-12-15']);
    $user = User::factory()->create();

    $this->travelTo(Carbon::parse('2026-12-15 23:30', 'Asia/Jakarta'));
    expect(app(VoucherService::class)->resolve('HEMAT10', $user, 100000)->code)->toBe('HEMAT10');

    $this->travelTo(Carbon::parse('2026-12-16 00:30', 'Asia/Jakarta'));
    expect(fn () => app(VoucherService::class)->resolve('HEMAT10', $user, 100000))
        ->toThrow(VoucherException::class, 'sudah berakhir');
});

test('an exhausted voucher is rejected', function () {
    voucherFixture(['quota' => 3]);
    Voucher::query()->update(['used_count' => 3]);

    expect(fn () => app(VoucherService::class)->resolve('HEMAT10', User::factory()->create(), 100000))
        ->toThrow(VoucherException::class, 'Kuota voucher ini sudah habis.');
});

// --- Memesan dengan voucher ---

test('an order records the voucher and a lower total', function () {
    $user = voucherUserWithCart(100000, 2);
    $voucher = voucherFixture();

    $order = app(PlaceOrder::class)->handle($user, voucherShippingData(), 'hemat10');

    expect($order->voucher_id)->toBe($voucher->id)
        ->and($order->voucher_code)->toBe('HEMAT10')
        ->and($order->discount_amount)->toBe(20000)
        ->and($order->total_amount)->toBe(180000)
        ->and($order->subtotal())->toBe(200000)
        ->and($voucher->fresh()->used_count)->toBe(1);
});

test('a voucher stacks on top of a product discount', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create([
        'price' => 100000,
        'stock' => 20,
        'is_active' => true,
        'discount_type' => 'percent',
        'discount_value' => 20,
    ]);
    app(CartService::class)->add($user, $product, 2);
    voucherFixture(['type' => 'fixed', 'value' => 10000]);

    $order = app(PlaceOrder::class)->handle($user, voucherShippingData(), 'HEMAT10');

    // 2 x 80.000 = 160.000, dikurangi voucher 10.000
    expect($order->total_amount)->toBe(150000)
        ->and($order->discount_amount)->toBe(10000);
});

test('an order without a voucher has no discount', function () {
    $user = voucherUserWithCart(100000, 1);

    $order = app(PlaceOrder::class)->handle($user, voucherShippingData());

    expect($order->voucher_id)->toBeNull()
        ->and($order->voucher_code)->toBeNull()
        ->and($order->discount_amount)->toBe(0)
        ->and($order->total_amount)->toBe(100000);
});

test('a rejected voucher creates no order and keeps the cart and stock', function () {
    $user = voucherUserWithCart(100000, 2);
    voucherFixture(['is_active' => false]);

    expect(fn () => app(PlaceOrder::class)->handle($user, voucherShippingData(), 'HEMAT10'))
        ->toThrow(VoucherException::class);

    expect(Order::count())->toBe(0)
        ->and(Product::first()->stock)->toBe(20)
        ->and(app(CartService::class)->items($user)->count())->toBe(1);
});

test('the last voucher slot goes to only one customer', function () {
    voucherFixture(['quota' => 1, 'per_user_limit' => null]);

    $first = voucherUserWithCart();
    app(PlaceOrder::class)->handle($first, voucherShippingData(), 'HEMAT10');

    $second = User::factory()->create();
    app(CartService::class)->add($second, Product::first(), 1);

    expect(fn () => app(PlaceOrder::class)->handle($second, voucherShippingData(), 'HEMAT10'))
        ->toThrow(VoucherException::class, 'Kuota voucher ini sudah habis.');

    expect(Voucher::first()->used_count)->toBe(1);
});

test('the per-customer limit is enforced until the order is cancelled', function () {
    $user = voucherUserWithCart();
    voucherFixture(['per_user_limit' => 1]);

    $first = app(PlaceOrder::class)->handle($user, voucherShippingData(), 'HEMAT10');

    app(CartService::class)->add($user, Product::first(), 1);

    expect(fn () => app(PlaceOrder::class)->handle($user, voucherShippingData(), 'HEMAT10'))
        ->toThrow(VoucherException::class, 'Kamu sudah memakai voucher ini.');

    app(UpdateOrderStatus::class)->handle($first, OrderStatus::Cancelled);

    expect(Voucher::first()->used_count)->toBe(0);

    $second = app(PlaceOrder::class)->handle($user, voucherShippingData(), 'HEMAT10');

    expect($second->voucher_code)->toBe('HEMAT10')
        ->and(Voucher::first()->used_count)->toBe(1);
});

test('cancelling an order without a voucher leaves voucher usage alone', function () {
    $user = voucherUserWithCart();
    voucherFixture();
    Voucher::query()->update(['used_count' => 4]);

    $order = app(PlaceOrder::class)->handle($user, voucherShippingData());
    app(UpdateOrderStatus::class)->handle($order, OrderStatus::Cancelled);

    expect(Voucher::first()->used_count)->toBe(4);
});

test('deleting a voucher keeps the code on past orders', function () {
    $user = voucherUserWithCart();
    $voucher = voucherFixture();

    $order = app(PlaceOrder::class)->handle($user, voucherShippingData(), 'HEMAT10');

    $voucher->delete();

    $order->refresh();

    expect($order->voucher_id)->toBeNull()
        ->and($order->voucher_code)->toBe('HEMAT10')
        ->and($order->discount_amount)->toBe(20000);
});

// --- Halaman checkout ---

test('checkout applies a voucher and places the order with the discount', function () {
    $user = voucherUserWithCart(100000, 2);
    voucherFixture(['type' => 'fixed', 'value' => 30000]);
    $this->actingAs($user);

    Livewire::test('pages::shop.checkout')
        ->set('voucherInput', 'hemat10')
        ->call('applyVoucher')
        ->assertHasNoErrors()
        ->assertSet('voucherCode', 'HEMAT10')
        ->set('recipient_name', 'Siti Aminah')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Melati No. 5')
        ->set('city', 'Bandung')
        ->set('province', 'Jawa Barat')
        ->set('postal_code', '40111')
        ->call('placeOrder')
        ->assertHasNoErrors();

    $order = Order::firstOrFail();

    expect($order->total_amount)->toBe(170000)
        ->and($order->discount_amount)->toBe(30000)
        ->and($order->voucher_code)->toBe('HEMAT10');
});

test('checkout shows an error for a bad code and does not apply it', function () {
    $this->actingAs(voucherUserWithCart());

    Livewire::test('pages::shop.checkout')
        ->set('voucherInput', 'NOPE')
        ->call('applyVoucher')
        ->assertHasErrors('voucherInput')
        ->assertSet('voucherCode', '');
});

test('checkout can remove an applied voucher', function () {
    $this->actingAs(voucherUserWithCart());
    voucherFixture();

    Livewire::test('pages::shop.checkout')
        ->set('voucherInput', 'HEMAT10')
        ->call('applyVoucher')
        ->assertSet('voucherCode', 'HEMAT10')
        ->call('removeVoucher')
        ->assertSet('voucherCode', '');
});

test('checkout drops a voucher that stopped being valid before ordering', function () {
    $user = voucherUserWithCart(100000, 2);
    voucherFixture();
    $this->actingAs($user);

    $component = Livewire::test('pages::shop.checkout')
        ->set('voucherInput', 'HEMAT10')
        ->call('applyVoucher')
        ->assertSet('voucherCode', 'HEMAT10');

    Voucher::query()->update(['is_active' => false]);

    $component
        ->set('recipient_name', 'Siti Aminah')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Melati No. 5')
        ->set('city', 'Bandung')
        ->set('province', 'Jawa Barat')
        ->set('postal_code', '40111')
        ->call('placeOrder');

    $order = Order::firstOrFail();

    expect($order->voucher_code)->toBeNull()
        ->and($order->total_amount)->toBe(200000);
});

// --- Admin ---

test('an admin can create a voucher and the code is saved in uppercase', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    fillVoucherForm(Livewire::test('pages::admin.vouchers'), [
        'value' => '15',
        'min_purchase' => '50000',
        'max_discount' => '25000',
        'quota' => '100',
        'starts_on' => '2026-12-20',
        'ends_on' => '2026-12-31',
    ])->call('save')->assertHasNoErrors();

    $voucher = Voucher::where('code', 'BARU50')->firstOrFail();

    expect($voucher->type)->toBe('percent')
        ->and($voucher->value)->toBe(15)
        ->and($voucher->min_purchase)->toBe(50000)
        ->and($voucher->max_discount)->toBe(25000)
        ->and($voucher->quota)->toBe(100)
        ->and($voucher->per_user_limit)->toBe(1)
        ->and($voucher->starts_on)->toStartWith('2026-12-20')
        ->and($voucher->ends_on)->toStartWith('2026-12-31');
});

test('a fixed voucher ignores the maximum discount', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    fillVoucherForm(Livewire::test('pages::admin.vouchers'), [
        'type' => 'fixed',
        'value' => '20000',
        'max_discount' => '5000',
    ])->call('save')->assertHasNoErrors();

    expect(Voucher::firstOrFail()->max_discount)->toBeNull();
});

test('a duplicate code is rejected', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    voucherFixture(['code' => 'BARU50']);

    fillVoucherForm(Livewire::test('pages::admin.vouchers'), ['code' => 'baru50'])
        ->call('save')
        ->assertHasErrors('code');

    expect(Voucher::count())->toBe(1);
});

test('invalid voucher input is rejected', function (array $input, string $errorField) {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    fillVoucherForm(Livewire::test('pages::admin.vouchers'), $input)
        ->call('save')
        ->assertHasErrors($errorField);

    expect(Voucher::count())->toBe(0);
})->with([
    'empty code' => [['code' => ''], 'code'],
    'code with spaces' => [['code' => 'AB CD'], 'code'],
    'zero value' => [['value' => '0'], 'value'],
    'empty value' => [['value' => ''], 'value'],
    'percent above 100' => [['value' => '101'], 'value'],
    'negative minimum purchase' => [['min_purchase' => '-1'], 'min_purchase'],
    'unknown type' => [['type' => 'abc'], 'type'],
    'end before start' => [['starts_on' => '2026-12-25', 'ends_on' => '2026-12-20'], 'ends_on'],
    'bad date format' => [['starts_on' => '20/12/2026'], 'starts_on'],
]);

test('an admin can edit a voucher', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    $voucher = voucherFixture();

    Livewire::test('pages::admin.vouchers')
        ->call('edit', $voucher->id)
        ->assertSet('code', 'HEMAT10')
        ->assertSet('value', '10')
        ->set('value', '25')
        ->call('save')
        ->assertHasNoErrors();

    expect($voucher->fresh()->value)->toBe(25);
});

test('the quota cannot go below what was already used', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    $voucher = voucherFixture(['quota' => 10]);
    Voucher::query()->update(['used_count' => 3]);

    Livewire::test('pages::admin.vouchers')
        ->call('edit', $voucher->id)
        ->set('quota', '2')
        ->call('save')
        ->assertHasErrors('quota');

    expect($voucher->fresh()->quota)->toBe(10);
});

test('an admin can switch a voucher off and on', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    $voucher = voucherFixture();

    Livewire::test('pages::admin.vouchers')->call('toggle', $voucher->id);
    expect($voucher->fresh()->is_active)->toBeFalse();

    Livewire::test('pages::admin.vouchers')->call('toggle', $voucher->id);
    expect($voucher->fresh()->is_active)->toBeTrue();
});

test('an admin can delete a voucher', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    $voucher = voucherFixture();

    Livewire::test('pages::admin.vouchers')
        ->call('confirmDelete', $voucher->id)
        ->call('delete');

    $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
});

test('the voucher list shows codes and statuses', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    voucherFixture(['code' => 'AKTIF1']);
    voucherFixture(['code' => 'MATI01', 'is_active' => false]);

    Livewire::test('pages::admin.vouchers')
        ->assertSee('AKTIF1')
        ->assertSee('MATI01')
        ->assertSee('Nonaktif');
});

// --- Tampilan pesanan ---

test('the customer order page shows the voucher line', function () {
    $user = voucherUserWithCart(100000, 2);
    voucherFixture();
    $order = app(PlaceOrder::class)->handle($user, voucherShippingData(), 'HEMAT10');

    $this->actingAs($user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])
        ->assertSee('Voucher HEMAT10')
        ->assertSee(Rupiah::format(200000))
        ->assertSee(Rupiah::format(20000))
        ->assertSee(Rupiah::format(180000));
});

test('the admin order page shows the voucher line', function () {
    $user = voucherUserWithCart(100000, 2);
    voucherFixture();
    $order = app(PlaceOrder::class)->handle($user, voucherShippingData(), 'HEMAT10');

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.orders.show', ['order' => $order])
        ->assertSee('Voucher HEMAT10')
        ->assertSee(Rupiah::format(20000))
        ->assertSee(Rupiah::format(180000));
});

test('order pages show no voucher line when none was used', function () {
    $user = voucherUserWithCart(100000, 1);
    $order = app(PlaceOrder::class)->handle($user, voucherShippingData());

    $this->actingAs($user);

    Livewire::test('pages::shop.orders.show', ['order' => $order])->assertDontSee('Voucher');

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.orders.show', ['order' => $order])->assertDontSee('Voucher');
});
