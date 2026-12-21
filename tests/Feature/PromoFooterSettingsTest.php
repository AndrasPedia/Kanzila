<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Support\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
});

test('the default promo bar, description and copyright show before any setting is saved', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Gratis ongkir untuk pembelian pertama')
        ->assertSee('Toko online serba ada, ditata rapi dalam satu tempat.')
        ->assertSee('Semua hak dilindungi.')
        ->assertDontSee('Hubungi kami');
});

test('the settings form starts with the current defaults', function () {
    Livewire::test('pages::admin.store-settings')
        ->assertSet('promoEnabled', true)
        ->assertSet('promoText', StoreSettings::DEFAULT_PROMO)
        ->assertSet('footerAbout', StoreSettings::DEFAULT_ABOUT)
        ->assertSet('footerEmail', '');
});

test('a new promo text appears on the store', function () {
    Livewire::test('pages::admin.store-settings')
        ->set('promoText', 'Diskon Akhir Tahun sampai 31 Desember')
        ->call('save')
        ->assertHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Diskon Akhir Tahun sampai 31 Desember')
        ->assertDontSee('Gratis ongkir untuk pembelian pertama');
});

test('the promo bar becomes a link when a link is set', function () {
    Livewire::test('pages::admin.store-settings')
        ->set('promoText', 'Lihat promo')
        ->set('promoLink', 'https://contoh.test/promo')
        ->call('save')
        ->assertHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="https://contoh.test/promo"', false);
});

test('the promo bar can be turned off', function () {
    Livewire::test('pages::admin.store-settings')
        ->set('promoText', 'Teks yang disembunyikan')
        ->set('promoEnabled', false)
        ->call('save')
        ->assertHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Teks yang disembunyikan')
        ->assertDontSee('Gratis ongkir untuk pembelian pertama');
});

test('the promo text is required only while the bar is enabled', function () {
    Livewire::test('pages::admin.store-settings')
        ->set('promoEnabled', true)
        ->set('promoText', '')
        ->call('save')
        ->assertHasErrors('promoText');

    Livewire::test('pages::admin.store-settings')
        ->set('promoEnabled', false)
        ->set('promoText', '')
        ->call('save')
        ->assertHasNoErrors();
});

test('only http and https promo links are accepted', function () {
    foreach (['javascript:alert(1)', 'ftp://contoh.test/file', 'bukan tautan'] as $bad) {
        Livewire::test('pages::admin.store-settings')
            ->set('promoLink', $bad)
            ->call('save')
            ->assertHasErrors('promoLink');
    }

    Livewire::test('pages::admin.store-settings')
        ->set('promoLink', 'http://contoh.test')
        ->call('save')
        ->assertHasNoErrors();
});

test('html in the promo text is escaped', function () {
    Livewire::test('pages::admin.store-settings')
        ->set('promoText', '<script>alert(1)</script>')
        ->call('save')
        ->assertHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('footer contact details show up with a phone link', function () {
    Livewire::test('pages::admin.store-settings')
        ->set('footerEmail', 'halo@tokomaju.test')
        ->set('footerPhone', '+62 812-3456-7890')
        ->set('footerAddress', 'Jl. Merdeka No. 10, Semarang')
        ->call('save')
        ->assertHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Hubungi kami')
        ->assertSee('halo@tokomaju.test')
        ->assertSee('Jl. Merdeka No. 10, Semarang')
        ->assertSee('mailto:halo@tokomaju.test', false)
        ->assertSee('tel:+6281234567890', false);
});

test('a custom footer description and copyright replace the defaults', function () {
    Livewire::test('pages::admin.store-settings')
        ->set('footerAbout', 'Toko batik pilihan dari Pekalongan.')
        ->set('footerCopyright', 'Hak cipta Toko Maju 2026')
        ->call('save')
        ->assertHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Toko batik pilihan dari Pekalongan.')
        ->assertSee('Hak cipta Toko Maju 2026')
        ->assertDontSee('Semua hak dilindungi.');
});

test('invalid footer contact details are rejected', function () {
    Livewire::test('pages::admin.store-settings')
        ->set('footerEmail', 'bukan-email')
        ->set('footerPhone', 'telepon-abc')
        ->call('save')
        ->assertHasErrors(['footerEmail', 'footerPhone']);
});

test('clearing the contact fields hides the contact block again', function () {
    Livewire::test('pages::admin.store-settings')
        ->set('footerEmail', 'halo@tokomaju.test')
        ->call('save');

    Livewire::test('pages::admin.store-settings')
        ->set('footerEmail', '')
        ->call('save')
        ->assertHasNoErrors();

    $this->get(route('home'))->assertOk()->assertDontSee('Hubungi kami');
});
test('the promo bar scrolls as a loop with copies hidden from screen readers', function () {
    $html = $this->get(route('home'))->getContent();

    expect($html)->toContain('promo-marquee__track')
        ->and($html)->toContain('aria-hidden="true"')
        ->and(substr_count($html, 'Gratis ongkir untuk pembelian pertama'))->toBeGreaterThan(1);
});

test('a disabled promo bar renders no marquee at all', function () {
    Livewire::test('pages::admin.store-settings')
        ->set('promoEnabled', false)
        ->call('save')
        ->assertHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('promo-marquee', false);
});
