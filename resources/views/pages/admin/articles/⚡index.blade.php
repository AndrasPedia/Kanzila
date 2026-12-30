<?php

use App\Models\Article;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('Artikel')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Locked]
    public ?int $deletingId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function articles(): LengthAwarePaginator
    {
        $keyword = trim($this->search);

        return Article::query()
            ->when($keyword !== '', fn ($query) => $query->where('title', 'like', '%'.$keyword.'%'))
            ->when($this->status === 'published', fn ($query) => $query->where('is_published', true))
            ->when($this->status === 'draft', fn ($query) => $query->where('is_published', false))
            ->latest('id')
            ->paginate(10);
    }

    #[Computed]
    public function deleting(): ?Article
    {
        return $this->deletingId ? Article::find($this->deletingId) : null;
    }

    public function toggle(int $id): void
    {
        $article = Article::findOrFail($id);

        $publishing = ! $article->is_published;

        $article->update([
            'is_published' => $publishing,
            'published_at' => $publishing ? ($article->published_at ?? now()) : $article->published_at,
        ]);
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;

        Flux::modal('delete-article')->show();
    }

    public function delete(): void
    {
        $article = $this->deleting;

        if ($article !== null) {
            $image = $article->image_path;

            $article->delete();

            if ($image) {
                Storage::disk('public')->delete($image);
            }

            Flux::toast(variant: 'success', text: 'Artikel berhasil dihapus.');
        }

        $this->deletingId = null;
        Flux::modal('delete-article')->close();
    }
}; ?>

<section class="w-full max-lg:[&_:has(.admin-sticky-filter)]:overflow-clip!">
    <x-admin.panel flush>
        {{-- Filter. HP: cari + tambah menempel di bawah header, sisanya ikut bergulir. sm ke atas: satu baris seperti semula. --}}
        <div class="max-sm:contents sm:flex sm:flex-wrap sm:items-center sm:gap-3 sm:border-b sm:border-zinc-200 sm:p-4 sm:dark:border-zinc-700">
            <div class="admin-sticky-filter flex items-center gap-2 border-b border-zinc-200 bg-white p-3 max-lg:sticky max-lg:top-[4.25rem] max-lg:z-[3] sm:contents dark:border-zinc-700 dark:bg-zinc-900">
                <div class="min-w-0 flex-1 sm:w-72 sm:flex-none">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        icon="magnifying-glass"
                        placeholder="Cari judul artikel..."
                    />
                </div>

                <div class="shrink-0 sm:order-last">
                    <div class="sm:hidden">
                        <flux:button variant="primary" icon="plus" :href="route('admin.articles.create')" wire:navigate title="Tambah Artikel" aria-label="Tambah Artikel" />
                    </div>

                    <div class="hidden sm:block">
                        <flux:button variant="primary" icon="plus" :href="route('admin.articles.create')" wire:navigate>
                            Tambah Artikel
                        </flux:button>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-3 border-b border-zinc-200 p-3 sm:contents dark:border-zinc-700">
                <x-admin.select wire:model.live="status" class="sm:w-auto">
                    <option value="">Semua status</option>
                    <option value="published">Terbit</option>
                    <option value="draft">Draf</option>
                </x-admin.select>

                <flux:text class="sm:ms-auto">{{ $this->articles->total() }} artikel</flux:text>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Artikel</th>
                        <th class="px-5 py-3 font-medium">Kategori</th>
                        <th class="px-5 py-3 font-medium">Tanggal terbit</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->articles as $article)
                        <tr wire:key="article-{{ $article->id }}">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                        @if ($article->image_path)
                                            <img src="{{ $article->imageUrl() }}" alt="{{ $article->title }}" class="size-full object-cover">
                                        @else
                                            <flux:icon name="newspaper" class="size-5 text-zinc-400" />
                                        @endif
                                    </div>

                                    <div class="min-w-0">
                                        <div class="max-w-md truncate font-medium text-zinc-900 dark:text-white">{{ $article->title }}</div>
                                        @if ($article->is_featured)
                                            <flux:badge color="amber" size="sm">Artikel utama</flux:badge>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">{{ $article->category->label() }}</td>
                            <td class="px-5 py-3 whitespace-nowrap text-zinc-500">
                                {{ $article->published_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-5 py-3">
                                @if (! $article->is_published)
                                    <flux:badge color="zinc" size="sm">Draf</flux:badge>
                                @elseif ($article->isLive())
                                    <flux:badge color="green" size="sm">Terbit</flux:badge>
                                @else
                                    <flux:badge color="blue" size="sm">Terjadwal</flux:badge>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <flux:button
                                        size="sm"
                                        :icon="$article->is_published ? 'eye-slash' : 'eye'"
                                        wire:click="toggle({{ $article->id }})"
                                        :title="$article->is_published ? 'Jadikan draf' : 'Terbitkan'"
                                        :aria-label="$article->is_published ? 'Jadikan draf' : 'Terbitkan'"
                                    />
                                    <flux:button size="sm" icon="pencil-square" :href="route('admin.articles.edit', $article)" wire:navigate title="Edit" aria-label="Edit" />
                                    <flux:button size="sm" variant="danger" icon="trash" wire:click="confirmDelete({{ $article->id }})" title="Hapus" aria-label="Hapus" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-zinc-500">Belum ada artikel.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->articles->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                {{ $this->articles->links() }}
            </div>
        @endif
    </x-admin.panel>

    <flux:modal name="delete-article" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus artikel?</flux:heading>
                <flux:text class="mt-2">
                    Artikel <strong>{{ $this->deleting?->title }}</strong> akan dihapus permanen beserta gambar sampulnya.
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
</section>