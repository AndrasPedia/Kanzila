<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the image cropper component renders its crop dialog', function () {
    $this->blade('<x-image-cropper model="image" />')
        ->assertSee('Potong foto')
        ->assertSee('cropperjs@1.6.1')
        ->assertSee('Foto dipotong persegi');
});

test('the admin product form uses the cropper for both photo inputs', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.products.form')
        ->assertSee('Potong foto')
        ->assertSee('Foto dipotong persegi');
});
