<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
});

test('an admin can add a category and the slug is generated', function () {
    Livewire::test('pages::admin.categories')
        ->call('create')
        ->set('name', '  Perlengkapan Dapur  ')
        ->set('description', 'Alat masak dan penyimpanan')
        ->call('save')
        ->assertHasNoErrors();

    $category = Category::where('name', 'Perlengkapan Dapur')->first();

    expect($category)->not->toBeNull();
    expect($category->slug)->toBe('perlengkapan-dapur');
    expect($category->description)->toBe('Alat masak dan penyimpanan');
});

test('an empty description is stored as null', function () {
    Livewire::test('pages::admin.categories')
        ->call('create')
        ->set('name', 'Olahraga')
        ->call('save')
        ->assertHasNoErrors();

    expect(Category::where('name', 'Olahraga')->first()->description)->toBeNull();
});

test('the name is required, unique and limited in length', function () {
    Category::factory()->create(['name' => 'Elektronik']);

    Livewire::test('pages::admin.categories')
        ->call('create')
        ->set('name', '   ')
        ->call('save')
        ->assertHasErrors('name');

    Livewire::test('pages::admin.categories')
        ->call('create')
        ->set('name', 'Elektronik')
        ->call('save')
        ->assertHasErrors('name');

    Livewire::test('pages::admin.categories')
        ->call('create')
        ->set('name', str_repeat('a', 101))
        ->call('save')
        ->assertHasErrors('name');

    Livewire::test('pages::admin.categories')
        ->call('create')
        ->set('name', 'Buku')
        ->set('description', str_repeat('a', 501))
        ->call('save')
        ->assertHasErrors('description');
});

test('names that produce the same slug still get unique slugs', function () {
    $component = Livewire::test('pages::admin.categories');

    $component->call('create')->set('name', 'Rumah Tangga')->call('save')->assertHasNoErrors();
    $component->call('create')->set('name', 'Rumah-Tangga')->call('save')->assertHasNoErrors();

    expect(Category::pluck('slug')->sort()->values()->all())
        ->toBe(['rumah-tangga', 'rumah-tangga-2']);
});

test('renaming a category keeps its slug and allows keeping its own name', function () {
    $category = Category::factory()->create(['name' => 'Fashion', 'slug' => 'fashion']);

    Livewire::test('pages::admin.categories')
        ->call('edit', $category->id)
        ->assertSet('name', 'Fashion')
        ->set('description', 'Pakaian dan aksesori')
        ->call('save')
        ->assertHasNoErrors();

    Livewire::test('pages::admin.categories')
        ->call('edit', $category->id)
        ->set('name', 'Busana')
        ->call('save')
        ->assertHasNoErrors();

    $category->refresh();

    expect($category->name)->toBe('Busana');
    expect($category->slug)->toBe('fashion');
});

test('an empty category can be deleted', function () {
    $category = Category::factory()->create();

    Livewire::test('pages::admin.categories')
        ->call('confirmDelete', $category->id)
        ->call('delete');

    expect(Category::find($category->id))->toBeNull();
});

test('a category with products cannot be deleted', function () {
    $category = Category::factory()->create();
    Product::factory()->for($category)->create();

    Livewire::test('pages::admin.categories')
        ->call('confirmDelete', $category->id)
        ->call('delete');

    expect(Category::find($category->id))->not->toBeNull();
});

test('a category whose products were only soft deleted still cannot be deleted', function () {
    $category = Category::factory()->create();
    Product::factory()->for($category)->create()->delete();

    Livewire::test('pages::admin.categories')
        ->call('confirmDelete', $category->id)
        ->call('delete');

    expect(Category::find($category->id))->not->toBeNull();
});

test('the list can be searched by name', function () {
    Category::factory()->create(['name' => 'Elektronik']);
    Category::factory()->create(['name' => 'Fashion']);

    Livewire::test('pages::admin.categories')
        ->set('search', 'Elek')
        ->assertSee('Elektronik')
        ->assertDontSee('Fashion');
});

test('a new category appears in the product form', function () {
    Category::factory()->create(['name' => 'Perlengkapan Dapur']);

    $this->get(route('admin.products.create'))
        ->assertOk()
        ->assertSee('Perlengkapan Dapur');
});
