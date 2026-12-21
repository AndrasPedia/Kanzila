<?php

use App\Models\Faq;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.shop')] #[Title('FAQ')] class extends Component {
    #[Url(as: 'cari')]
    public string $search = '';

    /**
     * @return Collection<int, Faq>
     */
    #[Computed]
    public function faqs(): Collection
    {
        $term = trim($this->search);

        return Faq::query()
            ->published()
            ->when($term !== '', fn (Builder $query) => $query->where(
                fn (Builder $q) => $q->where('question', 'like', "%{$term}%")->orWhere('answer', 'like', "%{$term}%"),
            ))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}; ?>

<section class="mx-auto w-full max-w-3xl space-y-8">
    <div class="space-y-3">
        <p class="text-xs font-semibold uppercase tracking-widest text-blue-800 dark:text-blue-400">Bantuan</p>
        <h1 class="text-4xl font-bold tracking-tight text-blue-950 dark:text-white">Pertanyaan yang Sering Diajukan</h1>
        <p class="text-slate-600 dark:text-zinc-400">Jawaban untuk hal-hal yang paling sering ditanyakan pelanggan kami.</p>
    </div>

    <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari pertanyaan..." clearable />

    @if ($this->faqs->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-slate-500 dark:border-zinc-700">
            {{ trim($search) !== '' ? 'Tidak ada pertanyaan yang cocok dengan pencarian Anda.' : 'Belum ada pertanyaan.' }}
        </div>
    @else
        <div>
            @foreach ($this->faqs as $faq)
                <details wire:key="faq-{{ $faq->id }}" class="group border-t border-slate-200 py-4 last:border-b dark:border-zinc-700">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-blue-950 dark:text-white [&::-webkit-details-marker]:hidden">
                        <span>{{ $faq->question }}</span>
                        <flux:icon name="chevron-down" class="size-5 shrink-0 text-slate-400 transition group-open:rotate-180" />
                    </summary>

                    <div class="mt-3 text-sm leading-relaxed whitespace-pre-line text-slate-600 dark:text-zinc-300">{{ $faq->answer }}</div>
                </details>
            @endforeach
        </div>
    @endif

    <div class="rounded-2xl bg-blue-50 p-5 text-sm text-slate-600 dark:bg-zinc-800 dark:text-zinc-300">
        Belum menemukan jawabannya?
        <a href="{{ route('chat') }}" class="font-semibold text-blue-800 underline dark:text-blue-400" wire:navigate>Tanya penjual langsung lewat chat</a>.
    </div>
</section>