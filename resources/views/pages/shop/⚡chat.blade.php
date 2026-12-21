<?php

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.user')] #[Title('Chat Penjual')] class extends Component {
    public string $body = '';

    public function mount(): void
    {
        $this->prefillFromProduct();
        $this->markRead();
    }

    /**
     * Bila pelanggan datang dari tombol "Tanya Penjual", isi kotak pesan dengan nama produknya.
     * Tidak dikirim otomatis; pelanggan bebas mengubahnya.
     */
    protected function prefillFromProduct(): void
    {
        $slug = request()->query('produk');

        if (! is_string($slug) || $slug === '') {
            return;
        }

        $product = Product::query()->active()->where('slug', $slug)->first();

        if ($product !== null) {
            $this->body = 'Halo, saya ingin bertanya tentang produk "'.$product->name.'". ';
        }
    }

    protected function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    #[Computed]
    public function conversation(): Conversation
    {
        return app(ChatService::class)->conversationFor($this->currentUser());
    }

    /**
     * 100 pesan terbaru, diurutkan dari yang paling lama ke yang paling baru.
     *
     * @return Collection<int, ChatMessage>
     */
    #[Computed]
    public function messages(): Collection
    {
        return $this->conversation->messages()
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * Tandai balasan toko sebagai sudah dibaca (dipanggil saat halaman dibuka dan tiap penyegaran).
     */
    public function markRead(): void
    {
        $marked = app(ChatService::class)->markRead($this->conversation, asAdmin: false);

        if ($marked > 0) {
            $this->dispatch('chat-read');
        }
    }

    public function send(): void
    {
        $user = $this->currentUser();

        $this->body = trim($this->body);

        $this->validate(
            ['body' => ['required', 'string', 'max:1000']],
            [],
            ['body' => 'Pesan'],
        );

        $key = 'chat-send:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('body', 'Terlalu banyak pesan dalam waktu singkat. Coba lagi sebentar lagi.');

            return;
        }

        RateLimiter::hit($key, 60);

        app(ChatService::class)->send($this->conversation, $user, $this->body);

        $this->reset('body');
        $this->dispatch('chat-scroll');
    }
}; ?>

<div class="mx-auto max-w-3xl">
    <x-admin.panel flush>
        <div class="flex items-center gap-3 border-b border-blue-100 px-5 py-4 dark:border-zinc-700">
            <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700 dark:bg-zinc-800">
                <flux:icon name="building-storefront" class="size-6" />
            </div>

            <div class="min-w-0">
                <div class="truncate text-lg font-semibold text-blue-950 dark:text-white">{{ config('app.name') }}</div>
                <p class="text-sm text-blue-900/70 dark:text-zinc-400">Tanyakan produk atau pesanan Anda kepada penjual.</p>
            </div>
        </div>

        {{-- Daftar pesan --}}
        <div
            wire:poll.5s.visible="markRead"
            x-data
            x-init="
                const el = $el;
                el.scrollTop = el.scrollHeight;
                new MutationObserver(() => {
                    if (el.scrollHeight - el.scrollTop - el.clientHeight < 120) {
                        el.scrollTop = el.scrollHeight;
                    }
                }).observe(el, { childList: true });
            "
            x-on:chat-scroll.window="$nextTick(() => $el.scrollTop = $el.scrollHeight)"
            class="h-[28rem] space-y-3 overflow-y-auto bg-blue-50/40 px-5 py-4 dark:bg-zinc-900"
        >
            @forelse ($this->messages as $message)
                <div
                    wire:key="msg-{{ $message->id }}"
                    @class(['flex', 'justify-end' => $message->is_from_customer])
                >
                    <div class="max-w-[80%]">
                        <div @class([
                            'whitespace-pre-line break-words rounded-2xl px-4 py-2 text-sm',
                            'rounded-br-sm bg-blue-700 text-white' => $message->is_from_customer,
                            'rounded-bl-sm border border-blue-100 bg-white text-blue-950 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100' => ! $message->is_from_customer,
                        ])>{{ $message->body }}</div>

                        <div @class([
                            'mt-1 text-xs text-blue-900/50 dark:text-zinc-500',
                            'text-end' => $message->is_from_customer,
                        ])>
                            {{ $message->created_at->format('d/m/Y H:i') }}
                            @if ($message->is_from_customer)
                                · {{ $message->read_at ? 'Dibaca' : 'Terkirim' }}
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="flex h-full flex-col items-center justify-center text-center">
                    <flux:icon name="chat-bubble-left-right" class="size-10 text-blue-300" />
                    <flux:text class="mt-3">Belum ada pesan. Tulis pertanyaan Anda di bawah.</flux:text>
                </div>
            @endforelse
        </div>

        {{-- Kotak tulis pesan --}}
        <form wire:submit="send" class="border-t border-blue-100 p-4 dark:border-zinc-700" novalidate>
            <div class="flex items-end gap-3">
                <div class="flex-1">
                    <flux:textarea
                        wire:model="body"
                        rows="2"
                        resize="none"
                        placeholder="Tulis pesan..."
                        x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.send() }"
                    />
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="send"
                    class="inline-flex items-center gap-2 rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:opacity-60"
                >
                    <flux:icon name="paper-airplane" class="size-4" />
                    Kirim
                </button>
            </div>

            <flux:error name="body" class="mt-2" />

            <flux:text class="mt-2 text-xs">Enter untuk mengirim, Shift+Enter untuk baris baru.</flux:text>
        </form>
    </x-admin.panel>
</div>