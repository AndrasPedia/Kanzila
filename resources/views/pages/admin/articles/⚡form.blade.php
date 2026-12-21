<?php

use App\Models\Article;
use App\Models\ArticleCategory;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.admin')] #[Title('Artikel')] class extends Component {
    use WithFileUploads;

    #[Locked]
    public ?int $articleId = null;

    #[Locked]
    public ?string $currentImageUrl = null;

    public string $title = '';
    public string $category_id = '';
    public string $excerpt = '';
    public string $body = '';
    public bool $is_featured = false;
    public bool $is_published = false;
    public string $published_at = '';
    public $image = null;

    public function mount(?Article $article = null): void
    {
        if (! $article?->exists) {
            return;
        }

        $this->articleId = $article->id;
        $this->title = $article->title;
        $this->category_id = (string) ($article->article_category_id ?? '');
        $this->excerpt = $article->excerpt;
        $this->body = $article->body;
        $this->is_featured = $article->is_featured;
        $this->is_published = $article->is_published;
        $this->published_at = $article->published_at?->format('Y-m-d\TH:i') ?? '';
        $this->currentImageUrl = $article->imageUrl();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'integer', 'exists:article_categories,id'],
            'excerpt' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:20000'],
            'is_featured' => ['boolean'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'title' => 'Judul',
            'category_id' => 'Kategori',
            'excerpt' => 'Ringkasan',
            'body' => 'Isi artikel',
            'published_at' => 'Tanggal terbit',
            'image' => 'Gambar sampul',
        ];
    }

    /**
     * @return Collection<int, ArticleCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return ArticleCategory::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Validasi gambar segera setelah dipilih, sebelum disimpan.
     */
    public function updatedImage(): void
    {
        $this->validateOnly('image');
    }

    public function save(): void
    {
        $this->title = trim($this->title);
        $this->excerpt = trim($this->excerpt);
        $this->body = trim($this->body);

        $validated = $this->validate();

        $article = $this->articleId ? Article::findOrFail($this->articleId) : new Article();
        $oldImage = $article->image_path;

        $publishedAt = filled($validated['published_at'] ?? null)
            ? Carbon::parse($validated['published_at'])
            : null;

        // Terbit tanpa tanggal berarti terbit sekarang (atau tetap pada tanggal lamanya).
        if ($validated['is_published'] && $publishedAt === null) {
            $publishedAt = $article->published_at ?? now();
        }

        $data = [
            'title' => $validated['title'],
            'article_category_id' => (int) $validated['category_id'],
            'excerpt' => $validated['excerpt'],
            'body' => $validated['body'],
            'is_featured' => $validated['is_featured'],
            'is_published' => $validated['is_published'],
            'published_at' => $publishedAt,
        ];

        if (! $article->exists) {
            $data['slug'] = Article::uniqueSlug($validated['title']);
        }

        if ($this->image) {
            $data['image_path'] = $this->image->store('articles', 'public');
        }

        DB::transaction(function () use ($article, $data): void {
            // Hanya satu artikel yang boleh menjadi artikel utama.
            if ($data['is_featured']) {
                Article::query()
                    ->where('is_featured', true)
                    ->when($article->exists, fn ($query) => $query->whereKeyNot($article->id))
                    ->update(['is_featured' => false]);
            }

            $article->fill($data)->save();
        });

        if ($this->image && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        Flux::toast(
            variant: 'success',
            text: $this->articleId ? 'Artikel berhasil diperbarui.' : 'Artikel berhasil ditambahkan.',
        );

        $this->redirectRoute('admin.articles.index', navigate: true);
    }
}; ?>

<section class="w-full">
    <form wire:submit="save" novalidate>
        <div class="grid gap-6 lg:grid-cols-3">
            <x-admin.panel
                :title="$articleId ? 'Edit Artikel' : 'Tambah Artikel'"
                description="Tulis artikel untuk blog toko."
                class="lg:col-span-2"
            >
                <div class="space-y-6">
                    <flux:input wire:model="title" label="Judul" type="text" autofocus />

                    <flux:field>
                        <flux:label>Kategori</flux:label>
                        <x-admin.select wire:model="category_id">
                            <option value="">Pilih kategori</option>
                            @foreach ($this->categories as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </x-admin.select>
                        <flux:error name="category_id" />
                        <flux:text class="text-xs">Kategori baru ditambahkan di menu Kategori, bagian Kategori Artikel.</flux:text>
                    </flux:field>

                    <flux:textarea
                        wire:model="excerpt"
                        label="Ringkasan"
                        rows="3"
                        description="Tampil di daftar artikel. Maksimal 300 karakter."
                    />

                    <flux:textarea
                        wire:model="body"
                        label="Isi artikel"
                        rows="16"
                        description="Pisahkan paragraf dengan satu baris kosong. Awali baris dengan ## untuk subjudul, atau dengan - untuk daftar poin."
                    />
                </div>
            </x-admin.panel>

            <div class="space-y-6">
                <x-admin.panel title="Gambar Sampul">
                    <div class="space-y-4">
                        <div class="flex aspect-video items-center justify-center overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                            @if ($image && ! $errors->has('image'))
                                <img src="{{ $image->temporaryUrl() }}" alt="Pratinjau gambar" class="size-full object-cover">
                            @elseif ($currentImageUrl)
                                <img src="{{ $currentImageUrl }}" alt="Gambar sampul saat ini" class="size-full object-cover">
                            @else
                                <flux:icon name="photo" class="size-12 text-zinc-400" />
                            @endif
                        </div>

                        <flux:field>
                            <input
                                type="file"
                                wire:model="image"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full text-sm text-zinc-600 file:me-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-zinc-700 hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-700 dark:file:text-zinc-100"
                            >
                            <flux:text class="text-xs">JPG, PNG, atau WebP. Maksimal 2 MB. Kosong berarti memakai gambar bentuk bawaan.</flux:text>
                            <div wire:loading wire:target="image" class="text-sm text-zinc-500">Mengunggah...</div>
                            <flux:error name="image" />
                        </flux:field>
                    </div>
                </x-admin.panel>

                <x-admin.panel title="Penerbitan">
                    <div class="space-y-4">
                        <flux:checkbox wire:model="is_published" label="Terbitkan" description="Artikel yang belum diterbitkan hanya berupa draf." />

                        <flux:input
                            wire:model="published_at"
                            type="datetime-local"
                            label="Tanggal terbit"
                            description="Kosongkan untuk terbit sekarang. Tanggal di masa depan berarti terjadwal."
                        />

                        <flux:checkbox wire:model="is_featured" label="Artikel utama" description="Tampil besar di atas halaman blog. Hanya satu artikel yang bisa menjadi utama." />
                    </div>
                </x-admin.panel>
            </div>
        </div>

        <div class="mt-6 flex items-center gap-3">
            <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">Simpan</flux:button>
            <flux:button :href="route('admin.articles.index')" wire:navigate>Batal</flux:button>
        </div>
    </form>
</section>