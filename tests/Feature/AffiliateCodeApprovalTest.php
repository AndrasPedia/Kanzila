<?php

use App\Enums\AffiliateCodeRequestStatus;
use App\Enums\UserRole;
use App\Exceptions\ReferralException;
use App\Models\AffiliateCodeRequest;
use App\Models\AffiliateProfile;
use App\Models\User;
use App\Services\AffiliateService;
use App\Services\ReferralService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function codeReqAffiliate(?string $code = 'LAMA1234'): User
{
    $user = User::factory()->create();

    AffiliateProfile::factory()->for($user)->state(['status' => 'approved', 'code' => $code])->create();

    return $user->fresh();
}

function codeReqRequest(User $affiliate, string $code): AffiliateCodeRequest
{
    return app(AffiliateService::class)->requestCode($affiliate->affiliateProfile, $code);
}

function codeReqAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

// --- Mengajukan ---

test('a new code is only a request until the admin approves it', function () {
    $affiliate = codeReqAffiliate('LAMA1234');

    $request = codeReqRequest($affiliate, ' baru5678 ');

    expect($request->code)->toBe('BARU5678')
        ->and($request->status)->toBe(AffiliateCodeRequestStatus::Pending)
        ->and($affiliate->affiliateProfile->fresh()->code)->toBe('LAMA1234');
});

test('an affiliate without a code can request the first one', function () {
    $affiliate = codeReqAffiliate(null);

    $request = codeReqRequest($affiliate, 'PERTAMA1');

    expect($request->status)->toBe(AffiliateCodeRequestStatus::Pending)
        ->and($affiliate->affiliateProfile->fresh()->code)->toBeNull();
});

test('a request must follow the code rules', function () {
    $affiliate = codeReqAffiliate();
    $service = app(AffiliateService::class);

    expect(fn () => $service->requestCode($affiliate->affiliateProfile, 'abc'))
        ->toThrow(InvalidArgumentException::class, 'Kode hanya boleh huruf dan angka');

    expect(fn () => $service->requestCode($affiliate->affiliateProfile, 'HEMAT-10'))
        ->toThrow(InvalidArgumentException::class, 'Kode hanya boleh huruf dan angka');

    expect(fn () => $service->requestCode($affiliate->affiliateProfile, 'lama1234'))
        ->toThrow(InvalidArgumentException::class, 'sudah menjadi kodemu');
});

test('a code already used by another affiliate cannot be requested', function () {
    codeReqAffiliate('PUNYALAIN');
    $affiliate = codeReqAffiliate('LAMA1234');

    expect(fn () => app(AffiliateService::class)->requestCode($affiliate->affiliateProfile, 'punyalain'))
        ->toThrow(InvalidArgumentException::class, 'sudah dipakai affiliate lain');
});

test('a code another affiliate is waiting on cannot be requested', function () {
    codeReqRequest(codeReqAffiliate('SATU1111'), 'REBUTAN1');

    $other = codeReqAffiliate('DUA22222');

    expect(fn () => app(AffiliateService::class)->requestCode($other->affiliateProfile, 'REBUTAN1'))
        ->toThrow(InvalidArgumentException::class, 'sedang diajukan affiliate lain');
});

test('only one request can wait at a time', function () {
    $affiliate = codeReqAffiliate();

    codeReqRequest($affiliate, 'BARU5678');

    expect(fn () => codeReqRequest($affiliate, 'BARU9999'))
        ->toThrow(InvalidArgumentException::class, 'masih punya pengajuan');
});

test('an affiliate who is not active cannot request a code', function () {
    $affiliate = codeReqAffiliate();
    $affiliate->affiliateProfile->forceFill(['status' => 'suspended'])->save();

    expect(fn () => codeReqRequest($affiliate, 'BARU5678'))
        ->toThrow(InvalidArgumentException::class, 'affiliate yang aktif');
});

// --- Keputusan admin ---

test('approving makes the new code work and the old one stop', function () {
    $affiliate = codeReqAffiliate('LAMA1234');
    $request = codeReqRequest($affiliate, 'BARU5678');

    app(AffiliateService::class)->approveCode($request);

    $buyer = User::factory()->create();
    $referral = app(ReferralService::class);

    expect($request->fresh()->status)->toBe(AffiliateCodeRequestStatus::Approved)
        ->and($request->fresh()->reviewed_at)->not->toBeNull()
        ->and($affiliate->affiliateProfile->fresh()->code)->toBe('BARU5678')
        ->and($referral->resolve('BARU5678', $buyer)->id)->toBe($affiliate->affiliateProfile->id)
        ->and(fn () => $referral->resolve('LAMA1234', $buyer))->toThrow(ReferralException::class);
});

test('the affiliate is told when a code is approved', function () {
    $affiliate = codeReqAffiliate();

    app(AffiliateService::class)->approveCode(codeReqRequest($affiliate, 'BARU5678'));

    $notification = $affiliate->notifications()->where('data->title', 'Kode referral disetujui')->firstOrFail();

    expect($notification->data['message'])->toContain('BARU5678')
        ->and($notification->data['url'])->toBe(route('affiliate.dashboard', [], false));
});

test('rejecting keeps the current code and gives the reason', function () {
    $affiliate = codeReqAffiliate('LAMA1234');
    $request = codeReqRequest($affiliate, 'BARU5678');

    app(AffiliateService::class)->rejectCode($request, 'Kode terlalu mirip merek lain');

    expect($request->fresh()->status)->toBe(AffiliateCodeRequestStatus::Rejected)
        ->and($request->fresh()->status_note)->toBe('Kode terlalu mirip merek lain')
        ->and($affiliate->affiliateProfile->fresh()->code)->toBe('LAMA1234');

    $notification = $affiliate->notifications()->where('data->title', 'Pengajuan kode ditolak')->firstOrFail();

    expect($notification->data['message'])->toContain('BARU5678')->toContain('terlalu mirip');
});

test('a request that was already decided cannot be decided again', function () {
    $request = codeReqRequest(codeReqAffiliate(), 'BARU5678');
    $service = app(AffiliateService::class);

    $service->approveCode($request);

    expect(fn () => $service->approveCode($request))->toThrow(InvalidArgumentException::class, 'sudah diproses')
        ->and(fn () => $service->rejectCode($request, 'Terlambat sekali'))->toThrow(InvalidArgumentException::class, 'sudah diproses')
        ->and(fn () => $service->cancelCode($request))->toThrow(InvalidArgumentException::class, 'sudah diproses');
});

test('approval fails when the code was taken in the meantime', function () {
    $affiliate = codeReqAffiliate('LAMA1234');
    $request = codeReqRequest($affiliate, 'BARU5678');

    // Kode itu terlanjur dipakai akun lain (misalnya diatur langsung oleh admin lewat database).
    codeReqAffiliate('BARU5678');

    expect(fn () => app(AffiliateService::class)->approveCode($request))
        ->toThrow(InvalidArgumentException::class, 'sudah dipakai affiliate lain');

    expect($request->fresh()->status)->toBe(AffiliateCodeRequestStatus::Pending)
        ->and($affiliate->affiliateProfile->fresh()->code)->toBe('LAMA1234');
});

test('approval fails for an affiliate who has been suspended since', function () {
    $affiliate = codeReqAffiliate('LAMA1234');
    $request = codeReqRequest($affiliate, 'BARU5678');

    $affiliate->affiliateProfile->forceFill(['status' => 'suspended'])->save();

    expect(fn () => app(AffiliateService::class)->approveCode($request))
        ->toThrow(InvalidArgumentException::class, 'tidak aktif');

    expect($affiliate->affiliateProfile->fresh()->code)->toBe('LAMA1234');
});

// --- Dashboard affiliate ---

test('the dashboard sends a request without changing the code', function () {
    $affiliate = codeReqAffiliate('LAMA1234');

    $this->actingAs($affiliate);

    Livewire::test('pages::affiliate.dashboard')
        ->set('code', 'baru5678')
        ->call('requestCode')
        ->assertHasNoErrors()
        ->assertSet('code', '')
        ->assertSee('Menunggu persetujuan admin')
        ->assertSee('BARU5678');

    expect(AffiliateCodeRequest::count())->toBe(1)
        ->and($affiliate->affiliateProfile->fresh()->code)->toBe('LAMA1234');
});

test('the dashboard refuses a bad or taken code', function () {
    codeReqAffiliate('PUNYALAIN');
    $affiliate = codeReqAffiliate('LAMA1234');

    $this->actingAs($affiliate);

    Livewire::test('pages::affiliate.dashboard')
        ->set('code', 'a')
        ->call('requestCode')
        ->assertHasErrors('code')
        ->set('code', 'punyalain')
        ->call('requestCode')
        ->assertHasErrors('code');

    expect(AffiliateCodeRequest::count())->toBe(0);
});

test('the affiliate can cancel a waiting request', function () {
    $affiliate = codeReqAffiliate();

    $this->actingAs($affiliate);

    Livewire::test('pages::affiliate.dashboard')
        ->set('code', 'BARU5678')
        ->call('requestCode')
        ->call('cancelRequest')
        ->assertDontSee('Menunggu persetujuan admin');

    expect(AffiliateCodeRequest::count())->toBe(0);
});

test('the dashboard shows why a request was rejected', function () {
    $affiliate = codeReqAffiliate();
    $request = codeReqRequest($affiliate, 'BARU5678');

    app(AffiliateService::class)->rejectCode($request, 'Kode terlalu mirip merek lain');

    $this->actingAs($affiliate);

    Livewire::test('pages::affiliate.dashboard')
        ->assertSee('ditolak')
        ->assertSee('Kode terlalu mirip merek lain');
});

// --- Halaman admin ---

test('the admin sees waiting requests and can approve one', function () {
    $affiliate = codeReqAffiliate('LAMA1234');
    $request = codeReqRequest($affiliate, 'BARU5678');

    $this->actingAs(codeReqAdmin());

    Livewire::test('pages::admin.affiliates')
        ->assertSee('Permintaan kode')
        ->assertSee('BARU5678')
        ->call('approveCode', $request->id)
        ->assertDontSee('Permintaan kode');

    expect($affiliate->affiliateProfile->fresh()->code)->toBe('BARU5678');
});

test('the admin can reject a request with a reason', function () {
    $affiliate = codeReqAffiliate('LAMA1234');
    $request = codeReqRequest($affiliate, 'BARU5678');

    $this->actingAs(codeReqAdmin());

    Livewire::test('pages::admin.affiliates')
        ->call('openNote', $request->id, 'reject-code')
        ->set('note', 'Kode terlalu mirip merek lain')
        ->call('submitNote')
        ->assertHasNoErrors();

    expect($request->fresh()->status)->toBe(AffiliateCodeRequestStatus::Rejected)
        ->and($affiliate->affiliateProfile->fresh()->code)->toBe('LAMA1234');
});

test('rejecting a request needs a reason', function () {
    $request = codeReqRequest(codeReqAffiliate(), 'BARU5678');

    $this->actingAs(codeReqAdmin());

    Livewire::test('pages::admin.affiliates')
        ->call('openNote', $request->id, 'reject-code')
        ->set('note', '')
        ->call('submitNote')
        ->assertHasErrors('note');

    expect($request->fresh()->status)->toBe(AffiliateCodeRequestStatus::Pending);
});
