<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the about page is open to guests', function () {
    $this->get(route('about'))
        ->assertOk()
        ->assertSee('Cerita di balik')
        ->assertSee('Nilai yang kami pegang')
        ->assertSee('Siap menemukan yang kamu cari?');
});

test('the timeline and team sections are hidden while they are empty', function () {
    config(['about.timeline' => [], 'about.team' => []]);

    $this->get(route('about'))
        ->assertOk()
        ->assertDontSee('Perjalanan kami')
        ->assertDontSee('Orang-orang di balik');
});

test('the timeline and team sections appear once they are filled', function () {
    config([
        'about.timeline' => [
            ['year' => '2024', 'title' => 'Toko pertama berdiri', 'text' => 'Dimulai dari garasi rumah.'],
        ],
        'about.team' => [
            ['name' => 'Budi Santoso', 'role' => 'Pendiri'],
        ],
    ]);

    $this->get(route('about'))
        ->assertOk()
        ->assertSee('Perjalanan kami')
        ->assertSee('2024')
        ->assertSee('Toko pertama berdiri')
        ->assertSee('Dimulai dari garasi rumah.')
        ->assertSee('Orang-orang di balik')
        ->assertSee('Budi Santoso')
        ->assertSee('Pendiri');
});

test('about page texts are escaped', function () {
    config([
        'about.vision' => '<script>alert(1)</script>',
        'about.team' => [['name' => '<b>Nama</b>', 'role' => 'Tim']],
    ]);

    $this->get(route('about'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<b>Nama</b>', false)
        ->assertSee('&lt;b&gt;Nama&lt;/b&gt;', false);
});

test('the navbar links to the about page', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('about'), false);
});
