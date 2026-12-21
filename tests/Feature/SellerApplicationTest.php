<?php

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\SellerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function sellerFormData(array $overrides = []): array
{
    return array_merge([
        'store_name' => 'Toko Maju Jaya',
        'description' => 'Menjual perlengkapan rumah tangga berkualitas dengan harga bersahabat.',
        'phone' => '081234567890',
    ], $overrides);
}

/**
 * @param  array<string, string>  $overrides
 */
function fillSellerApplication(mixed $component, array $overrides = []): mixed
{
    foreach (sellerFormData($overrides) as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

function sellerAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

// --- Pengajuan oleh pelanggan ---

test('a customer can apply to become a seller', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    fillSellerApplication(Livewire::test('pages::shop.seller-apply'))
        ->call('submit')
        ->assertHasNoErrors();

    $profile = SellerProfile::firstOrFail();

    expect($profile->user_id)->toBe($user->id)
        ->and($profile->status)->toBe(SellerStatus::Pending)
        ->and($profile->slug)->toBe('toko-maju-jaya')
        ->and($profile->phone)->toBe('081234567890')
        ->and($user->fresh()->isSeller())->toBeFalse();
});

test('invalid applications are rejected', function (array $input, string $errorField) {
    $this->actingAs(User::factory()->create());

    fillSellerApplication(Livewire::test('pages::shop.seller-apply'), $input)
        ->call('submit')
        ->assertHasErrors($errorField);

    expect(SellerProfile::count())->toBe(0);
})->with([
    'empty store name' => [['store_name' => ''], 'store_name'],
    'store name too short' => [['store_name' => 'ab'], 'store_name'],
    'store name too long' => [['store_name' => str_repeat('a', 61)], 'store_name'],
    'empty description' => [['description' => ''], 'description'],
    'description too short' => [['description' => 'Terlalu pendek'], 'description'],
    'empty phone' => [['phone' => ''], 'phone'],
    'phone with letters' => [['phone' => 'abc12345'], 'phone'],
]);

test('a store name that is already taken is rejected regardless of case', function () {
    SellerProfile::factory()->create(['store_name' => 'Toko Maju Jaya', 'slug' => 'toko-maju-jaya']);

    $this->actingAs(User::factory()->create());

    fillSellerApplication(Livewire::test('pages::shop.seller-apply'), ['store_name' => 'toko maju jaya'])
        ->call('submit')
        ->assertHasErrors('store_name');

    expect(SellerProfile::count())->toBe(1);
});

test('a second application is refused while one is waiting', function () {
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->create(['store_name' => 'Toko Pertama', 'slug' => 'toko-pertama']);

    $this->actingAs($user);

    fillSellerApplication(Livewire::test('pages::shop.seller-apply'), ['store_name' => 'Toko Kedua'])
        ->call('submit');

    expect(SellerProfile::count())->toBe(1)
        ->and(SellerProfile::first()->store_name)->toBe('Toko Pertama');
});

test('approved and suspended accounts cannot apply again', function (string $state) {
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => $state])->create();

    expect(fn () => app(SellerService::class)->apply($user, sellerFormData()))
        ->toThrow(InvalidArgumentException::class);
})->with(['approved', 'suspended']);

test('a rejected application can be corrected and sent again', function () {
    $user = User::factory()->create();
    $old = SellerProfile::factory()->for($user)->rejected()->create(['store_name' => 'Toko Lama', 'slug' => 'toko-lama']);

    $this->actingAs($user);

    Livewire::test('pages::shop.seller-apply')
        ->assertSet('store_name', 'Toko Lama')
        ->assertSee('Pengajuan sebelumnya ditolak')
        ->assertSee('Deskripsi toko kurang jelas.')
        ->set('store_name', 'Toko Baru Lebih Jelas')
        ->call('submit')
        ->assertHasNoErrors();

    $profile = $old->fresh();

    expect(SellerProfile::count())->toBe(1)
        ->and($profile->status)->toBe(SellerStatus::Pending)
        ->and($profile->store_name)->toBe('Toko Baru Lebih Jelas')
        ->and($profile->slug)->toBe('toko-baru-lebih-jelas')
        ->and($profile->status_note)->toBeNull()
        ->and($profile->reviewed_at)->toBeNull();
});

test('an admin account cannot apply', function () {
    expect(fn () => app(SellerService::class)->apply(sellerAdmin(), sellerFormData()))
        ->toThrow(InvalidArgumentException::class);
});

test('the apply page shows the current state', function () {
    $user = User::factory()->create();
    $profile = SellerProfile::factory()->for($user)->create();

    $this->actingAs($user);

    Livewire::test('pages::shop.seller-apply')->assertSee('Pengajuanmu sedang ditinjau');

    $profile->forceFill(['status' => SellerStatus::Approved])->save();
    Livewire::test('pages::shop.seller-apply')->assertSee('Kamu sudah menjadi penjual');

    $profile->forceFill(['status' => SellerStatus::Suspended, 'status_note' => 'Melanggar aturan toko.'])->save();
    Livewire::test('pages::shop.seller-apply')
        ->assertSee('Akun penjualmu ditangguhkan')
        ->assertSee('Melanggar aturan toko.');
});

// --- Akses area penjual ---

test('guests are redirected to login from the seller dashboard', function () {
    $this->get(route('seller.dashboard'))->assertRedirect(route('login'));
});

test('only approved sellers can open the seller dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $this->get(route('seller.dashboard'))->assertForbidden();

    foreach (['pending', 'rejected', 'suspended'] as $state) {
        $other = User::factory()->create();
        SellerProfile::factory()->for($other)->state(['status' => $state])->create();

        $this->actingAs($other);
        $this->get(route('seller.dashboard'))->assertForbidden();
    }

    $seller = User::factory()->create();
    SellerProfile::factory()->for($seller)->approved()->create(['store_name' => 'Toko Resmi', 'slug' => 'toko-resmi']);

    $this->actingAs($seller);
    $this->get(route('seller.dashboard'))->assertOk()->assertSee('Toko Resmi');
});

test('admins cannot open the seller dashboard', function () {
    $this->actingAs(sellerAdmin());

    $this->get(route('seller.dashboard'))->assertForbidden();
});

test('the sidebar offers the right link', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('user.dashboard'))->assertOk()->assertSee('Jadi Penjual');

    $seller = User::factory()->create();
    SellerProfile::factory()->for($seller)->approved()->create();
    $this->actingAs($seller);

    $this->get(route('user.dashboard'))->assertOk()->assertSee('Toko Saya')->assertDontSee('Jadi Penjual');
});

// --- Peninjauan admin ---

test('an admin can approve an application', function () {
    $profile = SellerProfile::factory()->create();
    $this->actingAs(sellerAdmin());

    Livewire::test('pages::admin.sellers')->call('approve', $profile->id);

    $profile->refresh();

    expect($profile->status)->toBe(SellerStatus::Approved)
        ->and($profile->reviewed_at)->not->toBeNull()
        ->and($profile->user->fresh()->isSeller())->toBeTrue();
});

test('rejecting needs a reason and shows it to the applicant', function () {
    $profile = SellerProfile::factory()->create();
    $this->actingAs(sellerAdmin());

    $component = Livewire::test('pages::admin.sellers')
        ->call('openNote', $profile->id, 'reject')
        ->call('submitNote')
        ->assertHasErrors('note');

    expect($profile->fresh()->status)->toBe(SellerStatus::Pending);

    $component->set('note', 'Deskripsi kurang jelas.')->call('submitNote')->assertHasNoErrors();

    $profile->refresh();

    expect($profile->status)->toBe(SellerStatus::Rejected)
        ->and($profile->status_note)->toBe('Deskripsi kurang jelas.');
});

test('an admin can suspend and reinstate a seller', function () {
    $profile = SellerProfile::factory()->approved()->create();
    $this->actingAs(sellerAdmin());

    $component = Livewire::test('pages::admin.sellers')
        ->call('openNote', $profile->id, 'suspend')
        ->set('note', 'Banyak keluhan pembeli.')
        ->call('submitNote');

    $profile->refresh();

    expect($profile->status)->toBe(SellerStatus::Suspended)
        ->and($profile->status_note)->toBe('Banyak keluhan pembeli.')
        ->and($profile->user->fresh()->isSeller())->toBeFalse();

    $component->call('reinstate', $profile->id);

    $profile->refresh();

    expect($profile->status)->toBe(SellerStatus::Approved)
        ->and($profile->status_note)->toBeNull()
        ->and($profile->user->fresh()->isSeller())->toBeTrue();
});

test('a rejected application can still be approved later', function () {
    $profile = SellerProfile::factory()->rejected()->create();

    app(SellerService::class)->approve($profile);

    expect($profile->fresh()->status)->toBe(SellerStatus::Approved)
        ->and($profile->fresh()->status_note)->toBeNull();
});

test('impossible status changes are refused', function () {
    $service = app(SellerService::class);

    $approved = SellerProfile::factory()->approved()->create();
    $pending = SellerProfile::factory()->create();

    expect(fn () => $service->approve($approved))->toThrow(InvalidArgumentException::class, 'tidak dapat diubah')
        ->and(fn () => $service->reinstate($pending))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $service->suspend($pending, 'alasan'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $service->reject($approved, 'alasan'))->toThrow(InvalidArgumentException::class);
});

test('the admin list shows the pending tab first and filters by status', function () {
    SellerProfile::factory()->create(['store_name' => 'Toko Menunggu', 'slug' => 'toko-menunggu']);
    SellerProfile::factory()->approved()->create(['store_name' => 'Toko Aktif', 'slug' => 'toko-aktif']);

    $this->actingAs(sellerAdmin());

    Livewire::test('pages::admin.sellers')
        ->assertSee('Toko Menunggu')
        ->assertDontSee('Toko Aktif')
        ->set('status', 'approved')
        ->assertSee('Toko Aktif')
        ->assertDontSee('Toko Menunggu')
        ->set('status', 'all')
        ->assertSee('Toko Menunggu')
        ->assertSee('Toko Aktif');
});
