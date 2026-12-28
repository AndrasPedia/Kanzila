<?php

use App\Models\Faq;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.admin')] #[Title('FAQ')] class extends Component {
    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $deletingId = null;

    public string $question = '';

    public string $answer = '';

    public bool $isPublished = true;

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:2000'],
            'isPublished' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'question' => 'Pertanyaan',
            'answer' => 'Jawaban',
        ];
    }

    /**
     * @return Collection<int, Faq>
     */
    #[Computed]
    public function faqs(): Collection
    {
        return Faq::query()->orderBy('sort_order')->orderBy('id')->get();
    }

    #[Computed]
    public function deleting(): ?Faq
    {
        return $this->deletingId ? Faq::find($this->deletingId) : null;
    }

    protected function resetForm(): void
    {
        $this->reset(['question', 'answer', 'editingId']);
        $this->isPublished = true;
        $this->resetValidation();
    }

    public function create(): void
    {
        $this->resetForm();

        Flux::modal('faq-form')->show();
    }

    public function edit(int $id): void
    {
        $faq = Faq::findOrFail($id);

        $this->resetForm();

        $this->editingId = $faq->id;
        $this->question = $faq->question;
        $this->answer = $faq->answer;
        $this->isPublished = $faq->is_published;

        Flux::modal('faq-form')->show();
    }

    public function save(): void
    {
        $this->question = trim($this->question);
        $this->answer = trim($this->answer);

        $this->validate();

        $faq = $this->editingId !== null ? Faq::findOrFail($this->editingId) : new Faq();

        $faq->fill([
            'question' => $this->question,
            'answer' => $this->answer,
            'is_published' => $this->isPublished,
        ]);

        if (! $faq->exists) {
            $faq->sort_order = (int) Faq::query()->max('sort_order') + 1;
        }

        $faq->save();

        Flux::modal('faq-form')->close();
        Flux::toast(variant: 'success', text: 'FAQ berhasil disimpan.');

        $this->resetForm();
    }

    public function toggle(int $id): void
    {
        $faq = Faq::findOrFail($id);

        $faq->update(['is_published' => ! $faq->is_published]);
    }

    public function move(int $id, string $direction): void
    {
        if (! in_array($direction, ['up', 'down'], true)) {
            return;
        }

        DB::transaction(function () use ($id, $direction): void {
            $ids = array_map(
                'intval',
                Faq::query()->orderBy('sort_order')->orderBy('id')->lockForUpdate()->pluck('id')->all(),
            );

            $index = array_search($id, $ids, true);

            if ($index === false) {
                return;
            }

            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if (! isset($ids[$target])) {
                return;
            }

            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

            foreach ($ids as $position => $faqId) {
                Faq::query()->whereKey($faqId)->update(['sort_order' => $position]);
            }
        });
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;

        Flux::modal('delete-faq')->show();
    }

    public function delete(): void
    {
        $faq = $this->deleting;

        if ($faq !== null) {
            $faq->delete();

            Flux::toast(variant: 'success', text: 'FAQ berhasil dihapus.');
        }

        $this->deletingId = null;
        Flux::modal('delete-faq')->close();
    }
}; ?>

<section class="w-full">
    <x-admin.panel flush>
        <div class="flex flex-col gap-3 border-b border-zinc-200 p-4 sm:flex-row sm:items-center dark:border-zinc-700">
            <flux:text>
                {{ $this->faqs->count() }} pertanyaan. Halaman FAQ toko menampilkan yang berstatus tampil, sesuai urutan di bawah.
            </flux:text>

            <flux:button class="sm:ms-auto" variant="primary" icon="plus" wire:click="create">
                Tambah FAQ
            </flux:button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Urutan</th>
                        <th class="px-5 py-3 font-medium">Pertanyaan</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->faqs as $faq)
                        <tr wire:key="faq-{{ $faq->id }}">
                            <td class="px-5 py-3">
                                <div class="flex gap-1">
                                    <flux:button size="xs" icon="chevron-up" :disabled="$loop->first" wire:click="move({{ $faq->id }}, 'up')" aria-label="Naikkan" />
                                    <flux:button size="xs" icon="chevron-down" :disabled="$loop->last" wire:click="move({{ $faq->id }}, 'down')" aria-label="Turunkan" />
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="max-w-xl">
                                    <div class="font-medium text-zinc-900 dark:text-white">{{ $faq->question }}</div>
                                    <div class="line-clamp-2 text-zinc-500">{{ $faq->answer }}</div>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <flux:badge :color="$faq->is_published ? 'green' : 'zinc'" size="sm">
                                    {{ $faq->is_published ? 'Tampil' : 'Disembunyikan' }}
                                </flux:badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <flux:button
                                        size="sm"
                                        :icon="$faq->is_published ? 'eye-slash' : 'eye'"
                                        wire:click="toggle({{ $faq->id }})"
                                        :title="$faq->is_published ? 'Sembunyikan' : 'Tampilkan'"
                                        :aria-label="$faq->is_published ? 'Sembunyikan' : 'Tampilkan'"
                                    />
                                    <flux:button size="sm" icon="pencil-square" wire:click="edit({{ $faq->id }})" title="Edit" aria-label="Edit" />
                                    <flux:button size="sm" variant="danger" icon="trash" wire:click="confirmDelete({{ $faq->id }})" title="Hapus" aria-label="Hapus" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-zinc-500">Belum ada FAQ.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.panel>

    {{-- Modal tambah / ubah --}}
    <flux:modal name="faq-form" class="w-full max-w-xl">
        <form wire:submit="save" class="space-y-5" novalidate>
            <flux:heading size="lg">{{ $editingId ? 'Ubah FAQ' : 'Tambah FAQ' }}</flux:heading>

            <flux:input wire:model="question" label="Pertanyaan" placeholder="Contoh: Berapa lama pengiriman?" />

            <flux:textarea wire:model="answer" label="Jawaban" rows="6" placeholder="Tulis jawaban yang jelas dan singkat." />

            <flux:switch wire:model="isPublished" label="Tampilkan di halaman FAQ" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Batal</flux:button>
                </flux:modal.close>

                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal konfirmasi hapus --}}
    <flux:modal name="delete-faq" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus FAQ?</flux:heading>
                <flux:text class="mt-2">
                    Pertanyaan <strong>{{ $this->deleting?->question }}</strong> akan dihapus permanen.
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