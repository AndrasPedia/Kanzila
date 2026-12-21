<?php

use App\Enums\UserRole;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function actingAsFaqAdmin(): void
{
    test()->actingAs(User::factory()->create(['role' => UserRole::Admin]));
}

test('an admin can create a faq and it goes to the end of the list', function () {
    actingAsFaqAdmin();
    Faq::factory()->create(['sort_order' => 3]);

    Livewire::test('pages::admin.faqs')
        ->call('create')
        ->set('question', '  Berapa lama pengiriman?  ')
        ->set('answer', "  2-3 hari kerja.\nTergantung kota tujuan.  ")
        ->call('save')
        ->assertHasNoErrors();

    $faq = Faq::where('question', 'Berapa lama pengiriman?')->first();

    expect($faq)->not->toBeNull();
    expect($faq->answer)->toBe("2-3 hari kerja.\nTergantung kota tujuan.");
    expect($faq->sort_order)->toBe(4);
    expect($faq->is_published)->toBeTrue();
});

test('question and answer are required and limited in length', function (string $field, string $value) {
    actingAsFaqAdmin();

    Livewire::test('pages::admin.faqs')
        ->call('create')
        ->set('question', 'Pertanyaan valid?')
        ->set('answer', 'Jawaban valid.')
        ->set($field, $value)
        ->call('save')
        ->assertHasErrors($field);

    expect(Faq::count())->toBe(0);
})->with([
    'empty question' => ['question', '   '],
    'long question' => ['question', str_repeat('a', 256)],
    'empty answer' => ['answer', ''],
    'long answer' => ['answer', str_repeat('a', 2001)],
]);

test('an admin can edit a faq', function () {
    actingAsFaqAdmin();

    $faq = Faq::factory()->create(['question' => 'Lama?', 'answer' => 'Jawaban lama.']);

    Livewire::test('pages::admin.faqs')
        ->call('edit', $faq->id)
        ->assertSet('question', 'Lama?')
        ->set('question', 'Baru?')
        ->set('isPublished', false)
        ->call('save')
        ->assertHasNoErrors();

    $faq->refresh();

    expect($faq->question)->toBe('Baru?');
    expect($faq->answer)->toBe('Jawaban lama.');
    expect($faq->is_published)->toBeFalse();
});

test('an admin can delete a faq', function () {
    actingAsFaqAdmin();

    $faq = Faq::factory()->create();

    Livewire::test('pages::admin.faqs')
        ->call('confirmDelete', $faq->id)
        ->call('delete');

    expect(Faq::find($faq->id))->toBeNull();
});

test('a faq can be hidden and shown again', function () {
    actingAsFaqAdmin();

    $faq = Faq::factory()->create();

    Livewire::test('pages::admin.faqs')->call('toggle', $faq->id);
    expect($faq->fresh()->is_published)->toBeFalse();

    Livewire::test('pages::admin.faqs')->call('toggle', $faq->id);
    expect($faq->fresh()->is_published)->toBeTrue();
});

test('faqs can be moved up and down', function () {
    actingAsFaqAdmin();

    $a = Faq::factory()->create(['sort_order' => 0]);
    $b = Faq::factory()->create(['sort_order' => 1]);
    $c = Faq::factory()->create(['sort_order' => 2]);

    $order = fn () => Faq::orderBy('sort_order')->pluck('id')->all();

    Livewire::test('pages::admin.faqs')->call('move', $c->id, 'up');
    expect($order())->toBe([$a->id, $c->id, $b->id]);

    Livewire::test('pages::admin.faqs')->call('move', $a->id, 'down');
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    // Di ujung daftar atau arah tidak dikenal: tidak terjadi apa-apa.
    Livewire::test('pages::admin.faqs')->call('move', $c->id, 'up');
    Livewire::test('pages::admin.faqs')->call('move', $c->id, 'sideways');
    expect($order())->toBe([$c->id, $a->id, $b->id]);
});

test('the public faq page is open to guests and shows published faqs in order', function () {
    Faq::factory()->create(['question' => 'Pertanyaan Kedua?', 'sort_order' => 2]);
    Faq::factory()->create(['question' => 'Pertanyaan Pertama?', 'sort_order' => 1]);
    Faq::factory()->unpublished()->create(['question' => 'Pertanyaan Tersembunyi?']);

    $this->get(route('faq'))
        ->assertOk()
        ->assertSeeInOrder(['Pertanyaan Pertama?', 'Pertanyaan Kedua?'])
        ->assertDontSee('Pertanyaan Tersembunyi?');
});

test('the public faq page shows an empty state', function () {
    $this->get(route('faq'))
        ->assertOk()
        ->assertSee('Belum ada pertanyaan.');
});

test('visitors can search faqs by question or answer', function () {
    Faq::factory()->create(['question' => 'Bagaimana cara membayar?', 'answer' => 'Transfer bank.']);
    Faq::factory()->create(['question' => 'Apakah ada garansi?', 'answer' => 'Garansi 7 hari untuk cacat produksi.']);

    Livewire::test('pages::shop.faq')
        ->set('search', 'membayar')
        ->assertSee('Bagaimana cara membayar?')
        ->assertDontSee('Apakah ada garansi?')
        ->set('search', 'cacat produksi')
        ->assertSee('Apakah ada garansi?')
        ->assertDontSee('Bagaimana cara membayar?')
        ->set('search', 'tidak-ada-yang-cocok')
        ->assertSee('Tidak ada pertanyaan yang cocok');
});

test('faq texts are escaped on the public page', function () {
    Faq::factory()->create(['question' => '<script>alert(1)</script>?', 'answer' => '<b>tebal</b>']);

    $this->get(route('faq'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<b>tebal</b>', false)
        ->assertSee('&lt;b&gt;tebal&lt;/b&gt;', false);
});

test('the home page shows published faqs and hides the section when there are none', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Pertanyaan yang sering diajukan');

    Faq::factory()->create(['question' => 'Apakah ada garansi?']);
    Faq::factory()->unpublished()->create(['question' => 'Pertanyaan Rahasia?']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Pertanyaan yang sering diajukan')
        ->assertSee('Apakah ada garansi?')
        ->assertDontSee('Pertanyaan Rahasia?');
});
