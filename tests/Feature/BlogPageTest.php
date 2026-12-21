<?php

use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the blog page is open to guests and lists published articles', function () {
    Article::factory()->create(['title' => 'Cara Memilih Tas']);

    $this->get(route('blog'))
        ->assertOk()
        ->assertSee('Cara Memilih Tas')
        ->assertSee('menit baca');
});

test('drafts and scheduled articles are not listed', function () {
    Article::factory()->create(['title' => 'Artikel Terbit']);
    Article::factory()->draft()->create(['title' => 'Artikel Draf']);
    Article::factory()->scheduled()->create(['title' => 'Artikel Terjadwal']);

    $this->get(route('blog'))
        ->assertSee('Artikel Terbit')
        ->assertDontSee('Artikel Draf')
        ->assertDontSee('Artikel Terjadwal');
});

test('the blog page shows an empty state without articles', function () {
    $this->get(route('blog'))
        ->assertOk()
        ->assertSee('Belum ada artikel');
});

test('the featured article is shown on top and not repeated in the list', function () {
    $featured = Article::factory()->featured()->create(['title' => 'Artikel Pilihan Utama']);
    Article::factory()->create(['title' => 'Artikel Biasa']);

    $this->get(route('blog'))
        ->assertSee('Artikel utama')
        ->assertSee('Artikel Pilihan Utama')
        ->assertSee('Artikel Biasa');

    $component = Livewire::test('pages::shop.blog');

    expect($component->instance()->featured?->id)->toBe($featured->id);
    expect($component->instance()->articles->pluck('id')->all())->not->toContain($featured->id);
});

test('a draft cannot be shown as the featured article', function () {
    Article::factory()->draft()->featured()->create(['title' => 'Draf Utama']);

    $this->get(route('blog'))->assertDontSee('Draf Utama');
});

test('articles can be filtered by category and the featured block is hidden', function () {
    $tips = ArticleCategory::factory()->create(['name' => 'Tips Uji', 'slug' => 'tips-uji']);
    $inspirasi = ArticleCategory::factory()->create(['name' => 'Inspirasi Uji', 'slug' => 'inspirasi-uji']);
    $panduan = ArticleCategory::factory()->create(['name' => 'Panduan Uji', 'slug' => 'panduan-uji']);

    Article::factory()->featured()->create(['title' => 'Utama Tips', 'article_category_id' => $tips->id]);
    Article::factory()->create(['title' => 'Satu Inspirasi', 'article_category_id' => $inspirasi->id]);
    Article::factory()->create(['title' => 'Satu Panduan', 'article_category_id' => $panduan->id]);

    Livewire::test('pages::shop.blog')
        ->call('selectCategory', 'inspirasi-uji')
        ->assertSee('Satu Inspirasi')
        ->assertDontSee('Satu Panduan')
        ->assertDontSee('Utama Tips')
        ->assertDontSee('Artikel utama');
});

test('an unknown category in the url is treated as all articles', function () {
    Article::factory()->create(['title' => 'Artikel Satu']);
    Article::factory()->create(['title' => 'Artikel Dua']);

    $this->get(route('blog', ['category' => 'sembarang']))
        ->assertOk()
        ->assertSee('Artikel Satu')
        ->assertSee('Artikel Dua');
});

test('load more shows six more articles each time', function () {
    Article::factory()->count(8)->create();

    $component = Livewire::test('pages::shop.blog')
        ->assertSee('Muat artikel lainnya');

    expect($component->instance()->articles)->toHaveCount(6);

    $component->call('loadMore')->assertDontSee('Muat artikel lainnya');

    expect($component->instance()->articles)->toHaveCount(8);
});

test('the load more button is hidden when everything is already shown', function () {
    Article::factory()->count(3)->create();

    Livewire::test('pages::shop.blog')->assertDontSee('Muat artikel lainnya');
});

test('the number of visible articles cannot be changed from the browser', function () {
    Article::factory()->count(2)->create();

    expect(fn () => Livewire::test('pages::shop.blog')->set('perPage', 5000))
        ->toThrow(Exception::class, 'Cannot update locked property');
});

test('a published article can be read by guests', function () {
    $article = Article::factory()->create([
        'title' => 'Panduan Memilih Sepatu',
        'slug' => 'panduan-memilih-sepatu',
        'body' => "## Ukuran\nPilih yang pas.\n\n- Ukur sore hari\n- Coba kedua kaki",
    ]);

    $this->get(route('blog.show', $article->slug))
        ->assertOk()
        ->assertSee('Panduan Memilih Sepatu')
        ->assertSee('Ukuran')
        ->assertSee('Pilih yang pas.')
        ->assertSee('Ukur sore hari')
        ->assertSee('Kembali ke blog');
});

test('drafts, scheduled and unknown articles return 404', function () {
    $draft = Article::factory()->draft()->create(['slug' => 'draf-rahasia']);
    $scheduled = Article::factory()->scheduled()->create(['slug' => 'belum-waktunya']);

    $this->get(route('blog.show', $draft->slug))->assertNotFound();
    $this->get(route('blog.show', $scheduled->slug))->assertNotFound();
    $this->get('/blog/tidak-ada')->assertNotFound();
});

test('article texts are escaped', function () {
    $article = Article::factory()->create([
        'slug' => 'uji-escape',
        'excerpt' => '<script>alert(1)</script>',
        'body' => '<b>tebal</b>',
    ]);

    $this->get(route('blog.show', $article->slug))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<b>tebal</b>', false)
        ->assertSee('&lt;b&gt;tebal&lt;/b&gt;', false);
});

test('related articles come from the same category and exclude the article itself', function () {
    $inspirasi = ArticleCategory::factory()->create(['name' => 'Inspirasi Uji']);
    $kabar = ArticleCategory::factory()->create(['name' => 'Kabar Uji']);

    $article = Article::factory()->create(['slug' => 'artikel-utama-uji', 'article_category_id' => $inspirasi->id]);
    $same = Article::factory()->create(['title' => 'Satu Kategori', 'article_category_id' => $inspirasi->id]);
    Article::factory()->create(['title' => 'Beda Kategori', 'article_category_id' => $kabar->id]);

    $component = Livewire::test('pages::shop.article', ['slug' => $article->slug]);

    $ids = $component->instance()->related->pluck('id')->all();

    expect($ids)->toBe([$same->id]);
});

test('the navbar links to the blog', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('blog'), false);
});
