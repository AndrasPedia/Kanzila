<?php

use App\Enums\UserRole;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('a visitor can subscribe and the email is normalised', function () {
    Livewire::test('pages::shop.newsletter-form')
        ->set('email', '  Budi.Santoso@Example.COM  ')
        ->call('subscribe')
        ->assertHasNoErrors()
        ->assertSet('subscribed', true)
        ->assertSet('email', '')
        ->assertSee('Terima kasih');

    $subscriber = NewsletterSubscriber::first();

    expect($subscriber->email)->toBe('budi.santoso@example.com');
    expect($subscriber->subscribed_at)->not->toBeNull();
});

test('subscribing twice with the same email keeps one row and shows the same message', function () {
    foreach (['budi@example.com', 'BUDI@example.com'] as $email) {
        Livewire::test('pages::shop.newsletter-form')
            ->set('email', $email)
            ->call('subscribe')
            ->assertHasNoErrors()
            ->assertSet('subscribed', true);
    }

    expect(NewsletterSubscriber::count())->toBe(1);
});

test('the email must be valid and present', function (string $value) {
    Livewire::test('pages::shop.newsletter-form')
        ->set('email', $value)
        ->call('subscribe')
        ->assertHasErrors('email')
        ->assertSet('subscribed', false);

    expect(NewsletterSubscriber::count())->toBe(0);
})->with([
    'empty' => [''],
    'spaces' => ['   '],
    'no at sign' => ['bukan-email'],
    'too long' => [str_repeat('a', 200).'@example.com'],
]);

test('too many attempts from one address are blocked', function () {
    foreach (range(1, 5) as $i) {
        Livewire::test('pages::shop.newsletter-form')
            ->set('email', "orang{$i}@example.com")
            ->call('subscribe')
            ->assertHasNoErrors();
    }

    Livewire::test('pages::shop.newsletter-form')
        ->set('email', 'keenam@example.com')
        ->call('subscribe')
        ->assertHasErrors('email');

    expect(NewsletterSubscriber::count())->toBe(5);
});

test('the blog page and the footer show the subscription form', function () {
    $this->get(route('blog'))
        ->assertOk()
        ->assertSee('Dapatkan artikel terbaru lewat email.')
        ->assertSee('Berlangganan')
        ->assertSee('Kabar dan promo lewat email');
});

test('the footer form is shown on the home page too', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Kabar dan promo lewat email');
});

test('an admin can list, search and delete subscribers', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    NewsletterSubscriber::factory()->create(['email' => 'sari@example.com']);
    $budi = NewsletterSubscriber::factory()->create(['email' => 'budi@example.com']);

    Livewire::test('pages::admin.subscribers')
        ->assertSee('sari@example.com')
        ->assertSee('budi@example.com')
        ->set('search', 'sari')
        ->assertSee('sari@example.com')
        ->assertDontSee('budi@example.com')
        ->set('search', '')
        ->call('confirmDelete', $budi->id)
        ->call('delete');

    expect(NewsletterSubscriber::find($budi->id))->toBeNull();
    expect(NewsletterSubscriber::count())->toBe(1);
});

test('an admin can download the subscriber list as csv', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    NewsletterSubscriber::factory()->create(['email' => 'sari@example.com']);

    Livewire::test('pages::admin.subscribers')
        ->call('export')
        ->assertFileDownloaded('langganan-email.csv');
});

test('csv cells that look like formulas are neutralised', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    // Waktu dibekukan supaya isi berkas bisa dibandingkan persis.
    $this->travelTo(Carbon::parse('2026-12-08 07:05:55'));

    NewsletterSubscriber::factory()->create(['email' => '=cmd@example.com']);

    Livewire::test('pages::admin.subscribers')
        ->call('export')
        ->assertFileDownloaded(
            'langganan-email.csv',
            "Email,\"Tanggal daftar\"\n'=cmd@example.com,\"2026-12-08 07:05:55\"\n",
        );
});

test('customers cannot open the subscriber list', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.subscribers'))->assertForbidden();
});
