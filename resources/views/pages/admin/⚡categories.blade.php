<?php

use App\Models\ArticleCategory;
use App\Models\Category;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('Kategori')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $deletingId = null;

    public string $name = '';

    public string $description = '';

    #[Locked]
    public ?int $editingArticleCategoryId = null;

    #[Locked]
    public ?int $deletingArticleCategoryId = null;

    public string $articleCategoryName = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Aturan untuk form kategori produk.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'Nama kategori',
            'description' => 'Deskripsi',
            'articleCategoryName' => 'Nama kategori artikel',
        ];
    }

    #[Computed]
    public function categories(): LengthAwarePaginator
    {
        $keyword = trim($this->search);

        return Category::query()
            ->withCount('products')
            ->when($keyword !== '', fn ($query) => $query->where('name', 'like', '%'.$keyword.'%'))
            ->orderBy('name')
            ->paginate(10);
    }

    #[Computed]
    public function deletingCategory(): ?Category
    {
        return $this->deletingId ? Category::find($this->deletingId) : null;
    }

    /**
     * @return Collection<int, ArticleCategory>
     */
    #[Computed]
    public function articleCategories(): Collection
    {
        return ArticleCategory::query()
            ->withCount('articles')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function deletingArticleCategory(): ?ArticleCategory
    {
        return $this->deletingArticleCategoryId ? ArticleCategory::find($this->deletingArticleCategoryId) : null;
    }

    protected function resetForm(): void
    {
        $this->reset(['name', 'description', 'editingId']);
        $this->resetValidation();
    }

    public function create(): void
    {
        $this->resetForm();

        Flux::modal('category-form')->show();
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);

        $this->resetForm();

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->description = $category->description ?? '';

        Flux::modal('category-form')->show();
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $this->description = trim($this->description);

        $validated = $this->validate();

        $data = [
            'name' => $validated['name'],
            'description' => ($validated['description'] ?? '') !== '' ? $validated['description'] : null,
        ];

        if ($this->editingId === null) {
            Category::create([...$data, 'slug' => Category::uniqueSlug($data['name'])]);

            $message = 'Kategori "'.$data['name'].'" berhasil ditambahkan.';
        } else {
            // Slug sengaja tidak diubah supaya tautan lama tetap berfungsi.
            Category::findOrFail($this->editingId)->update($data);

            $message = 'Kategori "'.$data['name'].'" berhasil diperbarui.';
        }

        Flux::modal('category-form')->close();
        Flux::toast(variant: 'success', text: $message);

        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;

        Flux::modal('delete-category')->show();
    }

    public function delete(): void
    {
        $category = $this->deletingCategory;

        if ($category !== null) {
            // Termasuk produk yang sudah dihapus lunak: barisnya masih ada dan menahan penghapusan.
            if ($category->products()->withTrashed()->exists()) {
                Flux::toast(variant: 'danger', text: 'Kategori "'.$category->name.'" masih dipakai produk, jadi tidak bisa dihapus.');
            } else {
                $category->delete();

                Flux::toast(variant: 'success', text: 'Kategori "'.$category->name.'" berhasil dihapus.');
            }
        }

        $this->deletingId = null;
        Flux::modal('delete-category')->close();

        // Jika halaman saat ini menjadi kosong, mundur satu halaman.
        unset($this->categories);

        if ($this->categories->isEmpty() && $this->categories->currentPage() > 1) {
            $this->previousPage();
            unset($this->categories);
        }
    }

    protected function resetArticleCategoryForm(): void
    {
        $this->reset(['articleCategoryName', 'editingArticleCategoryId']);
        $this->resetValidation('articleCategoryName');
    }

    public function createArticleCategory(): void
    {
        $this->resetArticleCategoryForm();

        Flux::modal('article-category-form')->show();
    }

    public function editArticleCategory(int $id): void
    {
        $category = ArticleCategory::findOrFail($id);

        $this->resetArticleCategoryForm();

        $this->editingArticleCategoryId = $category->id;
        $this->articleCategoryName = $category->name;

        Flux::modal('article-category-form')->show();
    }

    public function saveArticleCategory(): void
    {
        $this->articleCategoryName = trim($this->articleCategoryName);

        $validated = $this->validate([
            'articleCategoryName' => [
                'required',
                'string',
                'max:60',
                Rule::unique('article_categories', 'name')->ignore($this->editingArticleCategoryId),
            ],
        ]);

        $name = $validated['articleCategoryName'];

        if ($this->editingArticleCategoryId === null) {
            ArticleCategory::create(['name' => $name, 'slug' => ArticleCategory::uniqueSlug($name)]);

            $message = 'Kategori artikel "'.$name.'" berhasil ditambahkan.';
        } else {
            // Slug tidak diubah supaya tautan penyaring blog yang lama tetap berfungsi.
            ArticleCategory::findOrFail($this->editingArticleCategoryId)->update(['name' => $name]);

            $message = 'Kategori artikel "'.$name.'" berhasil diperbarui.';
        }

        unset($this->articleCategories);

        Flux::modal('article-category-form')->close();
        Flux::toast(variant: 'success', text: $message);

        $this->resetArticleCategoryForm();
    }

    public function confirmDeleteArticleCategory(int $id): void
    {
        $this->deletingArticleCategoryId = $id;

        Flux::modal('delete-article-category')->show();
    }

    public function deleteArticleCategory(): void
    {
        $category = $this->deletingArticleCategory;

        if ($category !== null) {
            if ($category->articles()->exists()) {
                Flux::toast(variant: 'danger', text: 'Kategori artikel "'.$category->name.'" masih dipakai artikel, jadi tidak bisa dihapus.');
            } else {
                $category->delete();

                Flux::toast(variant: 'success', text: 'Kategori artikel "'.$category->name.'" berhasil dihapus.');
            }
        }

        $this->deletingArticleCategoryId = null;

        Flux::modal('delete-article-category')->close();

        unset($this->articleCategories);
    }
}; ?>

<section class="w-full space-y-10">
    {{-- Kategori produk --}}
    <div class="space-y-3">
        <flux:heading size="lg">Kategori Produk</flux:heading>

        <x-admin.panel flush>
            <div class="flex flex-col gap-3 border-b border-zinc-200 p-4 sm:flex-row sm:items-center dark:border-zinc-700">
                <div class="sm:w-72">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        icon="magnifying-glass"
                        placeholder="Cari nama kategori..."
                    />
                </div>

                <flux:text class="sm:ms-auto">{{ $this->categories->total() }} kategori</flux:text>

                <flux:button variant="primary" icon="plus" wire:click="create">
                    Tambah Kategori
                </flux:button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Slug</th>
                            <th class="px-5 py-3 font-medium">Deskripsi</th>
                            <th class="px-5 py-3 font-medium">Produk</th>
                            <th class="px-5 py-3 font-medium text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($this->categories as $category)
                            <tr wire:key="category-{{ $category->id }}">
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-white">{{ $category->name }}</td>
                                <td class="px-5 py-3 text-zinc-500">{{ $category->slug }}</td>
                                <td class="max-w-xs truncate px-5 py-3">{{ $category->description ?: '-' }}</td>
                                <td class="px-5 py-3">
                                    <flux:badge :color="$category->products_count > 0 ? 'blue' : 'zinc'" size="sm">
                                        {{ $category->products_count }}
                                    </flux:badge>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <flux:button size="sm" icon="pencil-square" wire:click="edit({{ $category->id }})">
                                            Edit
                                        </flux:button>
                                        <flux:button
                                            size="sm"
                                            variant="danger"
                                            icon="trash"
                                            :disabled="$category->products_count > 0"
                                            :title="$category->products_count > 0 ? 'Masih dipakai produk' : null"
                                            wire:click="confirmDelete({{ $category->id }})"
                                        >
                                            Hapus
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-zinc-500">
                                    {{ trim($search) !== '' ? 'Tidak ada kategori yang cocok.' : 'Belum ada kategori.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($this->categories->hasPages())
                <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                    {{ $this->categories->links() }}
                </div>
            @endif
        </x-admin.panel>
    </div>

    {{-- Kategori artikel --}}
    <div class="space-y-3">
        <flux:heading size="lg">Kategori Artikel</flux:heading>

        <x-admin.panel flush>
            <div class="flex flex-col gap-3 border-b border-zinc-200 p-4 sm:flex-row sm:items-center dark:border-zinc-700">
                <flux:text>Dipakai untuk mengelompokkan artikel di blog.</flux:text>

                <flux:text class="sm:ms-auto">{{ $this->articleCategories->count() }} kategori</flux:text>

                <flux:button variant="primary" icon="plus" wire:click="createArticleCategory">
                    Tambah Kategori Artikel
                </flux:button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Slug</th>
                            <th class="px-5 py-3 font-medium">Artikel</th>
                            <th class="px-5 py-3 font-medium text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($this->articleCategories as $articleCategory)
                            <tr wire:key="article-category-{{ $articleCategory->id }}">
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-white">{{ $articleCategory->name }}</td>
                                <td class="px-5 py-3 text-zinc-500">{{ $articleCategory->slug }}</td>
                                <td class="px-5 py-3">
                                    <flux:badge :color="$articleCategory->articles_count > 0 ? 'blue' : 'zinc'" size="sm">
                                        {{ $articleCategory->articles_count }}
                                    </flux:badge>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <flux:button size="sm" icon="pencil-square" wire:click="editArticleCategory({{ $articleCategory->id }})">
                                            Edit
                                        </flux:button>
                                        <flux:button
                                            size="sm"
                                            variant="danger"
                                            icon="trash"
                                            :disabled="$articleCategory->articles_count > 0"
                                            :title="$articleCategory->articles_count > 0 ? 'Masih dipakai artikel' : null"
                                            wire:click="confirmDeleteArticleCategory({{ $articleCategory->id }})"
                                        >
                                            Hapus
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-zinc-500">Belum ada kategori artikel.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.panel>
    </div>

    {{-- Modal tambah / ubah kategori produk --}}
    <flux:modal name="category-form" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-6" novalidate>
            <flux:heading size="lg">{{ $editingId ? 'Ubah Kategori' : 'Tambah Kategori' }}</flux:heading>

            <flux:input wire:model="name" label="Nama kategori" placeholder="Contoh: Perlengkapan Dapur" />

            <flux:textarea wire:model="description" label="Deskripsi (opsional)" rows="3" />

            @unless ($editingId)
                <flux:text class="text-sm">Alamat (slug) dibuat otomatis dari nama dan tidak berubah setelahnya.</flux:text>
            @endunless

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Batal</flux:button>
                </flux:modal.close>

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">
                    Simpan
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal konfirmasi hapus kategori produk --}}
    <flux:modal name="delete-category" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus kategori?</flux:heading>
                <flux:text class="mt-2">
                    Kategori <strong>{{ $this->deletingCategory?->name }}</strong> akan dihapus permanen.
                    Tindakan ini tidak bisa dibatalkan.
                </flux:text>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Batal</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" wire:click="delete">Ya, Hapus</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal tambah / ubah kategori artikel --}}
    <flux:modal name="article-category-form" class="w-full max-w-md">
        <form wire:submit="saveArticleCategory" class="space-y-6" novalidate>
            <flux:heading size="lg">{{ $editingArticleCategoryId ? 'Ubah Kategori Artikel' : 'Tambah Kategori Artikel' }}</flux:heading>

            <flux:input wire:model="articleCategoryName" label="Nama kategori artikel" placeholder="Contoh: Resep dan Tips" maxlength="60" />

            @unless ($editingArticleCategoryId)
                <flux:text class="text-sm">Alamat (slug) dibuat otomatis dari nama dan tidak berubah setelahnya.</flux:text>
            @endunless

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Batal</flux:button>
                </flux:modal.close>

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveArticleCategory">
                    Simpan
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal konfirmasi hapus kategori artikel --}}
    <flux:modal name="delete-article-category" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus kategori artikel?</flux:heading>
                <flux:text class="mt-2">
                    Kategori <strong>{{ $this->deletingArticleCategory?->name }}</strong> akan dihapus permanen.
                    Tindakan ini tidak bisa dibatalkan.
                </flux:text>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Batal</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" wire:click="deleteArticleCategory">Ya, Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</section>