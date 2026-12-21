<?php

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function actingAsArticleAdmin(): void
{
    test()->actingAs(User::factory()->create(['role' => UserRole::Admin]));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function fillArticleForm($component, array $overrides = [])
{
    $values = array_merge([
        'title' => 'Tips Memilih Sepatu',
        'category_id' => (string) ArticleCategory::factory()->create()->id,
        'excerpt' => 'Cara memilih sepatu yang nyaman.',
        'body' => "## Ukuran\nPilih ukuran yang pas.\n\n- Ukur sore hari\n- Coba kedua kaki",
    ], $overrides);

    foreach ($values as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

test('an admin can create and publish an article', function () {
    actingAsArticleAdmin();

    fillArticleForm(Livewire::test('pages::admin.articles.form'))
        ->set('is_published', true)
        ->call('save')
        ->assertHasNoErrors();

    $article = Article::first();

    expect($article)->not->toBeNull();
    expect($article->title)->toBe('Tips Memilih Sepatu');
    expect($article->slug)->toBe('tips-memilih-sepatu');
    expect($article->article_category_id)->not->toBeNull();
    expect($article->category)->toBeInstanceOf(ArticleCategory::class);
    expect($article->is_published)->toBeTrue();
    expect($article->published_at)->not->toBeNull();
    expect($article->isLive())->toBeTrue();
});

test('an article saved as a draft has no publish date', function () {
    actingAsArticleAdmin();

    fillArticleForm(Livewire::test('pages::admin.articles.form'))
        ->call('save')
        ->assertHasNoErrors();

    $article = Article::first();

    expect($article->is_published)->toBeFalse();
    expect($article->published_at)->toBeNull();
    expect($article->isLive())->toBeFalse();
});

test('an article with a future date is scheduled and not live yet', function () {
    actingAsArticleAdmin();

    fillArticleForm(Livewire::test('pages::admin.articles.form'))
        ->set('is_published', true)
        ->set('published_at', now()->addDays(3)->format('Y-m-d\TH:i'))
        ->call('save')
        ->assertHasNoErrors();

    expect(Article::first()->isLive())->toBeFalse();
    expect(Article::published()->count())->toBe(0);
});

test('article fields are required and limited in length', function (string $field, mixed $value) {
    actingAsArticleAdmin();

    fillArticleForm(Livewire::test('pages::admin.articles.form'), [$field => $value])
        ->call('save')
        ->assertHasErrors($field);

    expect(Article::count())->toBe(0);
})->with([
    'empty title' => ['title', '   '],
    'long title' => ['title', str_repeat('a', 161)],
    'no category' => ['category_id', ''],
    'unknown category' => ['category_id', 'sembarang'],
    'missing category id' => ['category_id', '999999'],
    'empty excerpt' => ['excerpt', ''],
    'long excerpt' => ['excerpt', str_repeat('a', 301)],
    'empty body' => ['body', ''],
    'long body' => ['body', str_repeat('a', 20001)],
]);

test('articles with the same title get unique slugs', function () {
    actingAsArticleAdmin();

    foreach (range(1, 2) as $ignored) {
        fillArticleForm(Livewire::test('pages::admin.articles.form'))->call('save');
    }

    expect(Article::orderBy('id')->pluck('slug')->all())
        ->toBe(['tips-memilih-sepatu', 'tips-memilih-sepatu-2']);
});

test('editing an article keeps its slug', function () {
    actingAsArticleAdmin();

    $article = Article::factory()->create(['title' => 'Judul Lama', 'slug' => 'judul-lama']);

    Livewire::test('pages::admin.articles.form', ['article' => $article])
        ->assertSet('title', 'Judul Lama')
        ->set('title', 'Judul Baru')
        ->call('save')
        ->assertHasNoErrors();

    $article->refresh();

    expect($article->title)->toBe('Judul Baru');
    expect($article->slug)->toBe('judul-lama');
});

test('only one article can be featured at a time', function () {
    actingAsArticleAdmin();

    $first = Article::factory()->featured()->create();

    fillArticleForm(Livewire::test('pages::admin.articles.form'))
        ->set('is_published', true)
        ->set('is_featured', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($first->fresh()->is_featured)->toBeFalse();
    expect(Article::where('is_featured', true)->count())->toBe(1);
});

test('a cover image can be uploaded and is replaced on the next upload', function () {
    Storage::fake('public');
    actingAsArticleAdmin();

    fillArticleForm(Livewire::test('pages::admin.articles.form'))
        ->set('image', UploadedFile::fake()->image('sampul.jpg'))
        ->call('save')
        ->assertHasNoErrors();

    $article = Article::first();
    $oldPath = $article->image_path;

    expect($oldPath)->not->toBeNull();
    Storage::disk('public')->assertExists($oldPath);

    Livewire::test('pages::admin.articles.form', ['article' => $article])
        ->set('image', UploadedFile::fake()->image('baru.png'))
        ->call('save')
        ->assertHasNoErrors();

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($article->fresh()->image_path);
});

test('a non image file or a huge image is rejected', function () {
    Storage::fake('public');
    actingAsArticleAdmin();

    fillArticleForm(Livewire::test('pages::admin.articles.form'))
        ->set('image', UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'))
        ->call('save')
        ->assertHasErrors('image');

    fillArticleForm(Livewire::test('pages::admin.articles.form'))
        ->set('image', UploadedFile::fake()->image('besar.jpg')->size(3000))
        ->call('save')
        ->assertHasErrors('image');

    expect(Article::count())->toBe(0);
});

test('the article list can be searched and filtered by status', function () {
    actingAsArticleAdmin();

    Article::factory()->create(['title' => 'Panduan Memilih Laptop']);
    Article::factory()->draft()->create(['title' => 'Draf Rahasia Toko']);

    Livewire::test('pages::admin.articles.index')
        ->set('search', 'laptop')
        ->assertSee('Panduan Memilih Laptop')
        ->assertDontSee('Draf Rahasia Toko')
        ->set('search', '')
        ->set('status', 'draft')
        ->assertSee('Draf Rahasia Toko')
        ->assertDontSee('Panduan Memilih Laptop');
});

test('an article can be published and unpublished from the list', function () {
    actingAsArticleAdmin();

    $article = Article::factory()->draft()->create();

    Livewire::test('pages::admin.articles.index')->call('toggle', $article->id);

    $article->refresh();
    expect($article->is_published)->toBeTrue();
    expect($article->published_at)->not->toBeNull();

    Livewire::test('pages::admin.articles.index')->call('toggle', $article->id);
    expect($article->fresh()->is_published)->toBeFalse();
});

test('deleting an article removes its cover image', function () {
    Storage::fake('public');
    actingAsArticleAdmin();

    Storage::disk('public')->put('articles/sampul.jpg', 'x');
    $article = Article::factory()->create(['image_path' => 'articles/sampul.jpg']);

    Livewire::test('pages::admin.articles.index')
        ->call('confirmDelete', $article->id)
        ->call('delete');

    expect(Article::find($article->id))->toBeNull();
    Storage::disk('public')->assertMissing('articles/sampul.jpg');
});

test('the published scope hides drafts and scheduled articles', function () {
    Article::factory()->create(['title' => 'Sudah Terbit']);
    Article::factory()->draft()->create();
    Article::factory()->scheduled()->create();

    expect(Article::published()->pluck('title')->all())->toBe(['Sudah Terbit']);
});

test('reading time is calculated from the body', function () {
    $short = Article::factory()->make(['body' => 'Hanya beberapa kata.']);
    $long = Article::factory()->make(['body' => str_repeat('kata ', 450)]);

    expect($short->readingMinutes())->toBe(1);
    expect($long->readingMinutes())->toBe(3);
});

test('article body is turned into headings, lists and paragraphs', function () {
    $article = Article::factory()->make([
        'body' => "## Ukuran\nPilih yang pas.\n\n- Ukur sore hari\n- Coba kedua kaki",
    ]);

    expect($article->blocks())->toBe([
        ['type' => 'heading', 'text' => 'Ukuran', 'items' => []],
        ['type' => 'paragraph', 'text' => 'Pilih yang pas.', 'items' => []],
        ['type' => 'list', 'text' => '', 'items' => ['Ukur sore hari', 'Coba kedua kaki']],
    ]);
});
