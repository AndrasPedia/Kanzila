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

test('the home page shows the default illustration without a hero image', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('storage/store/', false);

    expect(StoreSettings::heroImageUrl())->toBeNull();
});

test('an admin can upload a hero image and it shows on the home page', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.store-settings')
        ->set('heroImage', UploadedFile::fake()->image('hero.jpg', 1000, 800))
        ->call('save')
        ->assertHasNoErrors();

    $path = StoreSettings::heroImagePath();

    expect($path)->not->toBeNull();
    Storage::disk('public')->assertExists($path);

    $this->get(route('home'))->assertOk()->assertSee($path, false);
});

test('uploading a new hero image removes the old file', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.store-settings')
        ->set('heroImage', UploadedFile::fake()->image('one.jpg', 1000, 800))
        ->call('save');

    $old = StoreSettings::heroImagePath();

    Livewire::test('pages::admin.store-settings')
        ->set('heroImage', UploadedFile::fake()->image('two.jpg', 1000, 800))
        ->call('save');

    Storage::disk('public')->assertMissing($old);
    Storage::disk('public')->assertExists(StoreSettings::heroImagePath());
});

test('the hero image can be removed', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.store-settings')
        ->set('heroImage', UploadedFile::fake()->image('hero.jpg', 1000, 800))
        ->call('save');

    $path = StoreSettings::heroImagePath();

    Livewire::test('pages::admin.store-settings')->call('removeHeroImage');

    Storage::disk('public')->assertMissing($path);
    expect(StoreSettings::heroImagePath())->toBeNull();
});

test('only real images up to 2 MB are accepted as the hero image', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.store-settings')
        ->set('heroImage', UploadedFile::fake()->create('file.pdf', 100, 'application/pdf'))
        ->assertHasErrors('heroImage');

    Livewire::test('pages::admin.store-settings')
        ->set('heroImage', UploadedFile::fake()->image('big.jpg', 1000, 800)->size(3000))
        ->assertHasErrors('heroImage');

    expect(StoreSettings::heroImagePath())->toBeNull();
});
