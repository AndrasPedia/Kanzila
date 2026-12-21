<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    app()->setLocale('id');
});

test('the login page is in Indonesian', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Masuk ke akun Anda')
        ->assertSee('Lupa kata sandi?')
        ->assertSee('Ingat saya')
        ->assertSee('Belum punya akun?')
        ->assertDontSee('Log in to your account');
});

test('the register page is in Indonesian', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Buat akun baru')
        ->assertSee('Nama lengkap')
        ->assertSee('Sudah punya akun?')
        ->assertDontSee('Create an account');
});

test('a failed login shows the Indonesian error', function () {
    User::factory()->create(['email' => 'budi@example.com']);

    $response = $this->post(route('login.store'), [
        'email' => 'budi@example.com',
        'password' => 'kata-sandi-salah',
    ]);

    $response->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toBe('Email atau kata sandi salah.');
});

test('the forgot password page is in Indonesian', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Lupa kata sandi')
        ->assertSee('Kirim tautan reset kata sandi');
});
