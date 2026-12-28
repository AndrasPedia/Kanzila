<?php

use App\Enums\AffiliateStatus;
use App\Enums\UserRole;
use App\Models\AffiliateCodeRequest;
use App\Models\AffiliateProfile;
use App\Models\User;
use App\Notifications\BuyerNotification;
use App\Services\AffiliateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function affiliateUser(string $state = 'approved', ?string $code = null): User
{
    $user = User::factory()->create();

    AffiliateProfile::factory()->for($user)->state(array_filter([
        'status' => $state,
        'code' => $code,
    ]))->create();

    return $user->fresh();
}

function affiliateAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function affiliateApplication(): array
{
    return [
        'phone' => '081234567890',
        'promotion_plan' => 'Saya aktif membagikan rekomendasi produk di Instagram dan TikTok.',
    ];
}

// --- Pengajuan ---

test('a customer can apply to become an affiliate', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::shop.affiliate-apply')
        ->set('phone', '081234567890')
        ->set('promotion_plan', 'Saya aktif membagikan rekomendasi produk di Instagram dan TikTok.')
        ->call('submit')
        ->assertHasNoErrors();

    $profile = $user->affiliateProfile()->firstOrFail();

    expect($profile->status)->toBe(AffiliateStatus::Pending)
        ->and($profile->code)->toBeNull();
});

test('invalid applications are rejected', function (string $field, string $value) {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::shop.affiliate-apply')
        ->set('phone', '081234567890')
        ->set('promotion_plan', 'Saya aktif membagikan rekomendasi produk di Instagram.')
        ->set($field, $value)
        ->call('submit')
        ->assertHasErrors($field);

    expect($user->affiliateProfile()->exists())->toBeFalse();
})->with([
    'empty phone' => ['phone', ''],
    'bad phone' => ['phone', 'abc'],
    'short plan' => ['promotion_plan', 'pendek'],
]);

test('an open application cannot be sent again', function (string $state) {
    $user = affiliateUser($state);

    expect(fn () => app(AffiliateService::class)->apply($user, affiliateApplication()))
        ->toThrow(InvalidArgumentException::class);
})->with(['pending', 'approved', 'suspended']);

test('a rejected application can be sent again', function () {
    $user = affiliateUser('rejected');

    app(AffiliateService::class)->apply($user, affiliateApplication());

    $profile = $user->affiliateProfile()->firstOrFail();

    expect($profile->status)->toBe(AffiliateStatus::Pending)
        ->and($profile->status_note)->toBeNull();
});

test('an admin account cannot apply', function () {
    expect(fn () => app(AffiliateService::class)->apply(affiliateAdmin(), affiliateApplication()))
        ->toThrow(InvalidArgumentException::class);
});

// --- Admin ---

test('the admin sees pending applications and can approve one', function () {
    $user = User::factory()->create(['name' => 'Rina Promotor']);
    $profile = AffiliateProfile::factory()->for($user)->create();

    $this->actingAs(affiliateAdmin());

    Livewire::test('pages::admin.affiliates')
        ->assertSee('Rina Promotor')
        ->call('approve', $profile->id);

    $profile->refresh();

    expect($profile->status)->toBe(AffiliateStatus::Approved)
        ->and($profile->reviewed_at)->not->toBeNull()
        ->and($user->isAffiliate())->toBeTrue();

    $notification = $user->notifications()->firstOrFail();

    expect($notification->type)->toBe(BuyerNotification::class)
        ->and($notification->data['title'])->toBe('Affiliate aktif');
});

test('rejecting needs a reason that the applicant can read', function () {
    $user = User::factory()->create();
    $profile = AffiliateProfile::factory()->for($user)->create();

    $this->actingAs(affiliateAdmin());

    Livewire::test('pages::admin.affiliates')
        ->call('openNote', $profile->id, 'reject')
        ->set('note', 'abc')
        ->call('submitNote')
        ->assertHasErrors('note');

    expect($profile->fresh()->status)->toBe(AffiliateStatus::Pending);

    Livewire::test('pages::admin.affiliates')
        ->call('openNote', $profile->id, 'reject')
        ->set('note', 'Rencana promosi kurang jelas.')
        ->call('submitNote')
        ->assertHasNoErrors();

    expect($profile->fresh()->status)->toBe(AffiliateStatus::Rejected)
        ->and($user->notifications()->firstOrFail()->data['message'])->toContain('Rencana promosi kurang jelas.');
});

test('an affiliate can be suspended and reinstated', function () {
    $user = affiliateUser();
    $profile = $user->affiliateProfile;

    $this->actingAs(affiliateAdmin());

    Livewire::test('pages::admin.affiliates')
        ->call('openNote', $profile->id, 'suspend')
        ->set('note', 'Melanggar aturan promosi.')
        ->call('submitNote')
        ->assertHasNoErrors();

    expect($profile->fresh()->status)->toBe(AffiliateStatus::Suspended)
        ->and($user->fresh()->isAffiliate())->toBeFalse();

    Livewire::test('pages::admin.affiliates')->call('reinstate', $profile->id);

    expect($profile->fresh()->status)->toBe(AffiliateStatus::Approved)
        ->and($user->fresh()->isAffiliate())->toBeTrue();
});

test('invalid status changes are refused', function () {
    $profile = affiliateUser()->affiliateProfile;
    $service = app(AffiliateService::class);

    expect(fn () => $service->approve($profile))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $service->reject($profile, 'Alasan apa saja'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $service->reinstate($profile))->toThrow(InvalidArgumentException::class);
});

// --- Akses ---

test('only approved affiliates can open the affiliate area', function () {
    $this->get(route('affiliate.dashboard'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());
    $this->get(route('affiliate.dashboard'))->assertForbidden();

    $this->actingAs(affiliateUser('pending'));
    $this->get(route('affiliate.dashboard'))->assertForbidden();

    $this->actingAs(affiliateUser('suspended'));
    $this->get(route('affiliate.dashboard'))->assertForbidden();

    $this->actingAs(affiliateUser());
    $this->get(route('affiliate.dashboard'))->assertOk();
});

test('the buyer sidebar offers the right affiliate entry', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('user.dashboard'))
        ->assertOk()
        ->assertSee('Jadi Affiliate')
        ->assertDontSee('Dashboard Affiliate');

    $this->actingAs(affiliateUser());

    $this->get(route('user.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Affiliate')
        ->assertDontSee('Jadi Affiliate');
});

// --- Kode referral ---
// Pengajuan, persetujuan, dan penolakan kode diuji di AffiliateCodeApprovalTest.

test('the dashboard shows the current code', function () {
    $this->actingAs(affiliateUser('approved', 'PROMO2026'));

    Livewire::test('pages::affiliate.dashboard')
        ->assertSee('PROMO2026');
});

test('invalid codes are not sent as a request', function (string $code) {
    $user = affiliateUser();

    $this->actingAs($user);

    Livewire::test('pages::affiliate.dashboard')
        ->set('code', $code)
        ->call('requestCode')
        ->assertHasErrors('code');

    expect(AffiliateCodeRequest::count())->toBe(0)
        ->and($user->affiliateProfile->fresh()->code)->toBeNull();
})->with([
    'empty' => [''],
    'too short' => ['abc'],
    'too long' => [str_repeat('A', 21)],
    'with space' => ['HEMAT 10'],
    'with dash' => ['HEMAT-10'],
]);
