<?php

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
});

test('the four original article categories exist after migrating', function () {
    expect(ArticleCategory::pluck('slug')->all())
        ->toContain('tips-belanja', 'inspirasi', 'panduan-produk', 'kabar-toko');
});

test('the categories page shows product and article categories on one page', function () {
    $this->get(route('admin.categories'))
        ->assertOk()
        ->assertSee('Kategori Produk')
        ->assertSee('Kategori Artikel')
        ->assertSee('Tips belanja');
});

test('an admin can add an article category with a generated slug', function () {
    Livewire::test('pages::admin.categories')
        ->call('createArticleCategory')
        ->set('articleCategoryName', '  Resep & Tips  ')
        ->call('saveArticleCategory')
        ->assertHasNoErrors();

    $category = ArticleCategory::where('name', 'Resep & Tips')->first();

    expect($category)->not->toBeNull()
        ->and($category->slug)->toBe('resep-tips');
});

test('the article category name is required, limited and unique', function () {
    ArticleCategory::factory()->create(['name' => 'Nama Ganda']);

    Livewire::test('pages::admin.categories')
        ->call('createArticleCategory')
        ->set('articleCategoryName', '')
        ->call('saveArticleCategory')
        ->assertHasErrors('articleCategoryName');

    Livewire::test('pages::admin.categories')
        ->call('createArticleCategory')
        ->set('articleCategoryName', str_repeat('a', 61))
        ->call('saveArticleCategory')
        ->assertHasErrors('articleCategoryName');

    Livewire::test('pages::admin.categories')
        ->call('createArticleCategory')
        ->set('articleCategoryName', 'Nama Ganda')
        ->call('saveArticleCategory')
        ->assertHasErrors('articleCategoryName');
});

test('renaming an article category keeps its slug', function () {
    $category = ArticleCategory::factory()->create(['name' => 'Nama Lama', 'slug' => 'nama-lama']);

    Livewire::test('pages::admin.categories')
        ->call('editArticleCategory', $category->id)
        ->assertSet('articleCategoryName', 'Nama Lama')
        ->set('articleCategoryName', 'Nama Baru')
        ->call('saveArticleCategory')
        ->assertHasNoErrors();

    $category->refresh();

    expect($category->name)->toBe('Nama Baru')
        ->and($category->slug)->toBe('nama-lama');
});

test('an unused article category can be deleted', function () {
    $category = ArticleCategory::factory()->create();

    Livewire::test('pages::admin.categories')
        ->call('confirmDeleteArticleCategory', $category->id)
        ->call('deleteArticleCategory');

    expect(ArticleCategory::find($category->id))->toBeNull();
});

test('an article category that still has articles cannot be deleted', function () {
    $category = ArticleCategory::factory()->create();
    Article::factory()->create(['article_category_id' => $category->id]);

    Livewire::test('pages::admin.categories')
        ->call('confirmDeleteArticleCategory', $category->id)
        ->call('deleteArticleCategory');

    expect(ArticleCategory::find($category->id))->not->toBeNull();
});

test('adding a product category does not touch article categories', function () {
    $before = ArticleCategory::count();

    Livewire::test('pages::admin.categories')
        ->call('create')
        ->set('name', 'Perlengkapan Dapur')
        ->call('save')
        ->assertHasNoErrors();

    expect(Category::where('name', 'Perlengkapan Dapur')->exists())->toBeTrue()
        ->and(ArticleCategory::count())->toBe($before);
});

test('a new article category can be chosen in the article form', function () {
    ArticleCategory::factory()->create(['name' => 'Kategori Baru Uji']);

    Livewire::test('pages::admin.articles.form')->assertSee('Kategori Baru Uji');
});

test('a new category shows up in the blog filter only once it has a published article', function () {
    $category = ArticleCategory::factory()->create(['name' => 'Kategori Blog Uji', 'slug' => 'kategori-blog-uji']);

    $this->get(route('blog'))->assertOk()->assertDontSee('Kategori Blog Uji');

    Article::factory()->draft()->create(['article_category_id' => $category->id]);

    $this->get(route('blog'))->assertOk()->assertDontSee('Kategori Blog Uji');

    Article::factory()->create(['title' => 'Isi Kategori Baru', 'article_category_id' => $category->id]);

    $this->get(route('blog'))->assertOk()->assertSee('Kategori Blog Uji');

    Livewire::test('pages::shop.blog')
        ->call('selectCategory', 'kategori-blog-uji')
        ->assertSee('Isi Kategori Baru');
});

test('an article without a category still renders', function () {
    $article = Article::factory()->create(['title' => 'Tanpa Kategori Uji', 'slug' => 'tanpa-kategori-uji']);
    $article->forceFill(['article_category_id' => null])->save();

    $this->get(route('blog'))->assertOk()->assertSee('Tanpa Kategori Uji')->assertSee('Tanpa kategori');
    $this->get(route('blog.show', 'tanpa-kategori-uji'))->assertOk();
});
