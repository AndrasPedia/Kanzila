<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Support\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

function storeAdmin(): User
{
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    test()->actingAs($admin);

    return $admin;
}

test('the settings page opens for an admin with the current name', function () {
    storeAdmin();

    $this->get(route('admin.store'))
        ->assertOk()
        ->assertSee('Identitas toko')
        ->assertSee('Nama toko');
});

test('saving the name updates the store everywhere', function () {
    storeAdmin();

    Livewire::test('pages::admin.store-settings')
        ->set('name', '  Toko Maju  ')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.store'));

    expect(StoreSettings::name())->toBe('Toko Maju')
        ->and(config('app.name'))->toBe('Toko Maju');

    $this->get(route('home'))->assertOk()->assertSee('Toko Maju');
    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Toko Maju');
});

test('the name is required and limited in length', function () {
    storeAdmin();

    Livewire::test('pages::admin.store-settings')
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name' => 'required']);

    Livewire::test('pages::admin.store-settings')
        ->set('name', str_repeat('a', 61))
        ->call('save')
        ->assertHasErrors(['name' => 'max']);
});

test('uploading a logo stores it and shows it in the layouts and favicon', function () {
    storeAdmin();

    Livewire::test('pages::admin.store-settings')
        ->set('logo', UploadedFile::fake()->image('logo.png', 200, 200))
        ->call('save')
        ->assertHasNoErrors();

    $path = StoreSettings::logoPath();

    expect($path)->not->toBeNull()
        ->and($path)->toStartWith('store/');

    Storage::disk('public')->assertExists($path);

    $url = StoreSettings::logoUrl();

    $this->get(route('home'))->assertOk()->assertSee($url, false);
    $this->get(route('admin.dashboard'))->assertOk()->assertSee($url, false);
});

test('replacing the logo deletes the old file', function () {
    storeAdmin();

    Livewire::test('pages::admin.store-settings')
        ->set('logo', UploadedFile::fake()->image('first.png', 100, 100))
        ->call('save');

    $first = StoreSettings::logoPath();

    Livewire::test('pages::admin.store-settings')
        ->set('logo', UploadedFile::fake()->image('second.jpg', 100, 100))
        ->call('save');

    $second = StoreSettings::logoPath();

    expect($second)->not->toBe($first);

    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
});

test('removing the logo deletes the file and falls back to the name only', function () {
    storeAdmin();

    Livewire::test('pages::admin.store-settings')
        ->set('logo', UploadedFile::fake()->image('logo.png', 100, 100))
        ->call('save');

    $path = StoreSettings::logoPath();

    Livewire::test('pages::admin.store-settings')->call('removeLogo');

    expect(StoreSettings::logoPath())->toBeNull()
        ->and(StoreSettings::logoUrl())->toBeNull();

    Storage::disk('public')->assertMissing($path);
});

test('only real images up to 2 MB are accepted as a logo', function () {
    storeAdmin();

    $component = Livewire::test('pages::admin.store-settings');

    $component->set('logo', UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'))
        ->assertHasErrors(['logo']);

    $component->set('logo', UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'))
        ->assertHasErrors(['logo']);

    $component->set('logo', UploadedFile::fake()->image('big.png')->size(3000))
        ->assertHasErrors(['logo']);

    expect(StoreSettings::logoPath())->toBeNull();
});

test('the login and register pages show the store name and logo', function () {
    StoreSettings::put(['store_name' => 'Toko Maju', 'store_logo' => 'store/logo.png']);

    $url = StoreSettings::logoUrl();

    foreach (['login', 'register'] as $routeName) {
        $this->get(route($routeName))
            ->assertOk()
            ->assertSee('Toko Maju')
            ->assertSee($url, false);
    }
});
