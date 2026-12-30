<?php

use App\Models\NewsletterSubscriber;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Layout('layouts.admin')] #[Title('Langganan Email')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Locked]
    public ?int $deletingId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function subscribers(): LengthAwarePaginator
    {
        $keyword = trim($this->search);

        return NewsletterSubscriber::query()
            ->when($keyword !== '', fn ($query) => $query->where('email', 'like', '%'.$keyword.'%'))
            ->latest('id')
            ->paginate(15);
    }

    #[Computed]
    public function deleting(): ?NewsletterSubscriber
    {
        return $this->deletingId ? NewsletterSubscriber::find($this->deletingId) : null;
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;

        Flux::modal('delete-subscriber')->show();
    }

    public function delete(): void
    {
        $subscriber = $this->deleting;

        if ($subscriber !== null) {
            $subscriber->delete();

            Flux::toast(variant: 'success', text: 'Email berhasil dihapus dari daftar.');
        }

        $this->deletingId = null;
        Flux::modal('delete-subscriber')->close();
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Email', 'Tanggal daftar']);

            NewsletterSubscriber::query()->orderBy('id')->chunk(500, function ($rows) use ($out): void {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $this->safeCell($row->email),
                        $row->subscribed_at?->format('Y-m-d H:i:s') ?? '',
                    ]);
                }
            });

            fclose($out);
        }, 'langganan-email.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Mencegah sel diperlakukan sebagai rumus saat CSV dibuka di spreadsheet.
     */
    protected function safeCell(string $value): string
    {
        return in_array(substr($value, 0, 1), ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}; ?>

<section class="w-full max-lg:[&_:has(.admin-sticky-filter)]:overflow-clip!">
    <x-admin.panel flush>
        {{-- Filter. HP: cari + unduh menempel di bawah header, jumlah ikut bergulir. sm ke atas: satu baris seperti semula. --}}
        <div class="max-sm:contents sm:flex sm:flex-wrap sm:items-center sm:gap-3 sm:border-b sm:border-zinc-200 sm:p-4 sm:dark:border-zinc-700">
            <div class="admin-sticky-filter flex items-center gap-2 border-b border-zinc-200 bg-white p-3 max-lg:sticky max-lg:top-[4.25rem] max-lg:z-[3] sm:contents dark:border-zinc-700 dark:bg-zinc-900">
                <div class="min-w-0 flex-1 sm:w-72 sm:flex-none">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        icon="magnifying-glass"
                        placeholder="Cari email..."
                    />
                </div>

                <div class="shrink-0 sm:order-last">
                    <div class="sm:hidden">
                        <flux:button icon="arrow-down-tray" wire:click="export" title="Unduh CSV" aria-label="Unduh CSV" />
                    </div>

                    <div class="hidden sm:block">
                        <flux:button icon="arrow-down-tray" wire:click="export">Unduh CSV</flux:button>
                    </div>
                </div>
            </div>

            <div class="border-b border-zinc-200 p-3 sm:contents dark:border-zinc-700">
                <flux:text class="sm:ms-auto">{{ $this->subscribers->total() }} pelanggan</flux:text>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Email</th>
                        <th class="px-5 py-3 font-medium">Tanggal daftar</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->subscribers as $subscriber)
                        <tr wire:key="subscriber-{{ $subscriber->id }}">
                            <td class="px-5 py-3 font-medium text-zinc-900 dark:text-white">{{ $subscriber->email }}</td>
                            <td class="px-5 py-3 whitespace-nowrap text-zinc-500">
                                {{ $subscriber->subscribed_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end">
                                    <flux:button size="sm" variant="danger" icon="trash" wire:click="confirmDelete({{ $subscriber->id }})" title="Hapus" aria-label="Hapus" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-10 text-center text-zinc-500">Belum ada pelanggan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->subscribers->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                {{ $this->subscribers->links() }}
            </div>
        @endif
    </x-admin.panel>

    <flux:modal name="delete-subscriber" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus email?</flux:heading>
                <flux:text class="mt-2">
                    <strong>{{ $this->deleting?->email }}</strong> akan dihapus dari daftar langganan.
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