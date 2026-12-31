<?php

use App\Enums\SellerStatus;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.user')] #[Title('Chat Penjual')] class extends Component {
    /** Slug toko lawan bicara; kosong berarti admin. */
    #[Url(as: 'toko')]
    public string $store = '';

    public string $body = '';
    
    /** Slug produk dari tombol "Tanya Penjual" (?produk=...). Dikosongkan setelah pesan terkirim supaya tidak menempel lagi saat halaman dimuat ulang. */
    #[Url(as: 'produk')]
    public string $productSlug = '';

    /** Produk yang ditempel pada pesan berikutnya (dari tombol "Tanya Penjual"). */
    #[Locked]
    public ?int $productId = null;

    /** Hanya memengaruhi tampilan HP: true = percakapan terbuka, false = daftar percakapan. */
    public bool $opened = false;

    public function mount(): void
    {
        $this->opened = request()->filled('toko');

        $this->prefillFromProduct();
        $this->markRead();
    }

    /**
     * Bila pelanggan datang dari tombol "Tanya Penjual", buka chat dengan penjual produk itu,
     * isi kotak pesan dengan nama produknya, dan tempelkan kartu produk. Tidak dikirim otomatis;
     * pelanggan bebas mengubah teksnya atau menghapus kartunya.
     */
    protected function prefillFromProduct(): void
    {
        $slug = $this->productSlug;

        if ($slug === '') {
            return;
        }

        $product = Product::query()->active()->with('seller')->where('slug', $slug)->first();

        if ($product === null) {
            return;
        }

        $this->body = 'Halo, saya ingin bertanya tentang produk "'.$product->name.'". ';
        $this->opened = true;
        $this->productId = $product->id;

        $seller = $product->seller;

        if ($seller !== null && $seller->isApproved() && $seller->user_id !== $this->currentUser()->id) {
            $this->store = $seller->slug;
        }
    }

    protected function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * Produk yang sedang ditempel pada kotak pesan; null bila tidak ada atau sudah tidak aktif.
     */
    #[Computed]
    public function attachedProduct(): ?Product
    {
        if ($this->productId === null) {
            return null;
        }

        return Product::query()->active()->find($this->productId);
    }

    /**
     * Toko lawan bicara. Null (berarti admin) bila tidak ada, belum aktif, atau toko milik sendiri.
     */
    #[Computed]
    public function profile(): ?SellerProfile
    {
        if ($this->store === '') {
            return null;
        }

        return SellerProfile::query()
            ->where('slug', $this->store)
            ->where('status', SellerStatus::Approved->value)
            ->where('user_id', '!=', $this->currentUser()->id)
            ->first();
    }

    #[Computed]
    public function conversation(): Conversation
    {
        return app(ChatService::class)->conversationFor($this->currentUser(), $this->profile);
    }

    /**
     * Percakapan dengan toko penjual yang sudah berisi pesan, terbaru di atas.
     *
     * @return Collection<int, Conversation>
     */
    #[Computed]
    public function threads(): Collection
    {
        return Conversation::query()
            ->with('seller')
            ->where('user_id', $this->currentUser()->id)
            ->whereNotNull('last_message_at')
            ->whereHas('seller', fn ($query) => $query->where('status', SellerStatus::Approved->value))
            ->withCount(['messages as unread_count' => fn ($query) => $query
                ->where('is_from_customer', false)
                ->whereNull('read_at')])
            ->latest('last_message_at')
            ->get();
    }

    /**
     * Balasan admin yang belum dibaca.
     */
    #[Computed]
    public function shopUnread(): int
    {
        return ChatMessage::query()
            ->where('is_from_customer', false)
            ->whereNull('read_at')
            ->whereHas('conversation', fn ($query) => $query
                ->where('user_id', $this->currentUser()->id)
                ->whereNull('seller_profile_id'))
            ->count();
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
            ->with('product')
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * Pindah ke percakapan lain. Slug kosong = admin.
     */
    public function openThread(string $slug): void
    {
        $this->store = $slug;
        $this->opened = true;
        $this->productId = null;
        $this->productSlug = '';
        $this->reset('body');

        unset($this->profile, $this->conversation, $this->messages, $this->threads, $this->shopUnread, $this->attachedProduct);

        $this->markRead();
    }

    /**
     * Kembali ke daftar percakapan (tombol kembali di HP).
     */
    public function close(): void
    {
        $this->opened = false;
    }

    /**
     * Lepas kartu produk dari pesan yang sedang ditulis.
     */
    public function removeProduct(): void
    {
        $this->productId = null;
        $this->productSlug = '';

        unset($this->attachedProduct);
    }

    /**
     * Tandai balasan di percakapan yang dibuka sebagai sudah dibaca (dipanggil saat halaman dibuka dan tiap penyegaran).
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

        app(ChatService::class)->send($this->conversation, $user, $this->body, $this->attachedProduct);

        $this->reset('body');
        $this->productId = null;
        $this->productSlug = '';

        unset($this->attachedProduct);

        $this->dispatch('chat-scroll');
    }
}; ?>

<div class="mx-auto grid max-w-5xl grid-cols-1 gap-4 lg:grid-cols-3">
    {{-- Daftar percakapan. Di HP disembunyikan saat sebuah percakapan terbuka. --}}
    <div @class([
        'min-w-0 lg:col-span-1',
        'hidden lg:block' => $opened,
    ])>
        <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white lg:flex lg:h-[calc(100svh-9rem)] lg:min-h-[26rem] lg:flex-col dark:border-zinc-700 dark:bg-zinc-900">
            <div class="max-h-[calc(100svh-9rem)] divide-y divide-blue-100 overflow-y-auto overscroll-contain lg:max-h-none lg:min-h-0 lg:flex-1 dark:divide-zinc-700">
                {{-- Admin --}}
                <button
                    type="button"
                    wire:click="openThread('')"
                    wire:key="thread-shop"
                    @class([
                        'flex w-full items-center gap-3 px-4 py-3 text-start transition hover:bg-blue-50 dark:hover:bg-zinc-800',
                        'lg:bg-blue-50 lg:dark:bg-zinc-800' => $this->profile === null,
                    ])
                >
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-700 dark:bg-zinc-700">
                        <flux:icon name="building-storefront" class="size-5" />
                    </span>

                    <span class="min-w-0 flex-1 truncate text-sm font-medium text-blue-950 dark:text-white">{{ config('app.name') }}</span>

                    @if ($this->shopUnread > 0)
                        <flux:badge color="red" size="sm">{{ $this->shopUnread }}</flux:badge>
                    @endif
                </button>

                {{-- Toko baru yang belum ada pesannya --}}
                @if ($this->profile && ! $this->threads->contains('seller_profile_id', $this->profile->id))
                    <button
                        type="button"
                        wire:click="openThread('{{ $this->profile->slug }}')"
                        wire:key="thread-new"
                        class="flex w-full items-center gap-3 px-4 py-3 text-start transition hover:bg-blue-50 lg:bg-blue-50 dark:hover:bg-zinc-800 lg:dark:bg-zinc-800"
                    >
                        <x-shop.store-avatar :seller="$this->profile" size="size-9 text-sm" />
                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-blue-950 dark:text-white">{{ $this->profile->store_name }}</span>
                        <flux:badge size="sm">Baru</flux:badge>
                    </button>
                @endif

                {{-- Toko penjual --}}
                @foreach ($this->threads as $thread)
                    <button
                        type="button"
                        wire:click="openThread('{{ $thread->seller->slug }}')"
                        wire:key="thread-{{ $thread->id }}"
                        @class([
                            'flex w-full items-center gap-3 px-4 py-3 text-start transition hover:bg-blue-50 dark:hover:bg-zinc-800',
                            'lg:bg-blue-50 lg:dark:bg-zinc-800' => $this->profile?->id === $thread->seller_profile_id,
                        ])
                    >
                        <x-shop.store-avatar :seller="$thread->seller" size="size-9 text-sm" />

                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium text-blue-950 dark:text-white">{{ $thread->seller->store_name }}</span>
                            <span class="block text-xs text-blue-900/50 dark:text-zinc-500">{{ $thread->last_message_at?->diffForHumans(short: true) }}</span>
                        </span>

                        @if ($thread->unread_count > 0)
                            <flux:badge color="red" size="sm">{{ $thread->unread_count }}</flux:badge>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Isi percakapan. Di HP tampil sebagai kartu penuh layar saat dibuka. --}}
    <div @class([
        'min-w-0 lg:col-span-2',
        'hidden lg:block' => ! $opened,
        'fixed inset-x-3 bottom-3 top-[4.5rem] z-[4] lg:static lg:z-auto' => $opened,
    ])>
        <div
            wire:key="chat-{{ $this->conversation->id }}"
            class="flex h-full flex-col overflow-hidden rounded-2xl border border-blue-100 bg-white lg:h-[calc(100svh-9rem)] lg:min-h-[26rem] dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="flex shrink-0 items-center gap-2 border-b border-blue-100 px-3 py-3 sm:gap-3 sm:px-5 sm:py-4 dark:border-zinc-700">
                <flux:button class="shrink-0 lg:hidden" size="sm" icon="arrow-left" variant="ghost" wire:click="close" aria-label="Kembali" />

                @if ($this->profile)
                    <x-shop.store-avatar :seller="$this->profile" size="size-11 text-base" />

                    <div class="min-w-0 flex-1">
                        <div class="truncate text-lg font-semibold text-blue-950 dark:text-white">{{ $this->profile->store_name }}</div>
                        <p class="hidden text-sm text-blue-900/70 sm:block dark:text-zinc-400">Tanyakan produk atau pesanan Anda kepada penjual toko ini.</p>
                    </div>

                    <a href="{{ route('store.show', $this->profile->slug) }}" wire:navigate class="shrink-0 text-sm font-medium text-blue-700 hover:underline">Lihat toko</a>
                @else
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700 dark:bg-zinc-800">
                        <flux:icon name="building-storefront" class="size-6" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="truncate text-lg font-semibold text-blue-950 dark:text-white">{{ config('app.name') }}</div>
                        <p class="hidden text-sm text-blue-900/70 sm:block dark:text-zinc-400">Tanyakan produk atau pesanan Anda kepada penjual.</p>
                    </div>
                @endif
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
                class="min-h-0 flex-1 space-y-3 overflow-y-auto overscroll-contain bg-blue-50/40 px-3 py-4 sm:px-5 dark:bg-zinc-900"
            >
                @forelse ($this->messages as $message)
                    <div
                        wire:key="msg-{{ $message->id }}"
                        @class(['flex', 'justify-end' => $message->is_from_customer])
                    >
                        <div class="min-w-0 max-w-[85%] sm:max-w-[80%]">
                            @if ($message->product)
                                <x-chat.product-card :product="$message->product" class="mb-1" />
                            @endif

                            <div @class([
                                'whitespace-pre-line rounded-2xl px-4 py-2 text-sm [overflow-wrap:anywhere]',
                                'rounded-br-sm bg-blue-700 text-white' => $message->is_from_customer,
                                'rounded-bl-sm border border-blue-100 bg-white text-blue-950 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100' => ! $message->is_from_customer,
                            ])>{{ $message->body }}</div>

                            <div @class([
                                'mt-1 text-xs text-blue-900/50 dark:text-zinc-500',
                                'text-end' => $message->is_from_customer,
                            ])>
                                {{ $message->created_at->format('d/m/Y H:i') }}
                                @if ($message->is_from_customer)
                                    &middot; {{ $message->read_at ? 'Dibaca' : 'Terkirim' }}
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
            <form wire:submit="send" class="shrink-0 border-t border-blue-100 p-3 sm:p-4 dark:border-zinc-700" novalidate>
                {{-- Produk yang akan ikut terkirim bersama pesan --}}
                @if ($this->attachedProduct)
                    <div class="mb-3 flex items-center gap-2">
                        <x-chat.product-card :product="$this->attachedProduct" />

                        <button
                            type="button"
                            wire:click="removeProduct"
                            aria-label="Hapus produk dari pesan"
                            class="flex size-8 shrink-0 items-center justify-center rounded-full border border-blue-100 text-blue-900/70 transition hover:bg-blue-50 hover:text-red-600 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                        >
                            <flux:icon name="x-mark" class="size-4" />
                        </button>
                    </div>
                @endif

                <div class="flex items-end gap-2 sm:gap-3">
                    <div class="min-w-0 flex-1">
                        <flux:textarea
                            wire:model="body"
                            rows="1"
                            resize="none"
                            style="field-sizing: content; min-height: 2.5rem; max-height: 10rem; padding-block: 0.4375rem; overflow-y: auto;"
                            placeholder="Tulis pesan..."
                            x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.send() }"
                        />
                    </div>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="send"
                        aria-label="Kirim"
                        class="inline-flex size-10 shrink-0 items-center justify-center gap-2 rounded-full bg-blue-700 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:opacity-60 sm:h-auto sm:w-auto sm:px-5 sm:py-2.5"
                    >
                        <flux:icon name="paper-airplane" class="size-4" />
                        <span class="hidden sm:inline">Kirim</span>
                    </button>
                </div>

                <flux:error name="body" class="mt-2" />

                <flux:text class="mt-2 hidden text-xs sm:block">Enter untuk mengirim, Shift+Enter untuk baris baru.</flux:text>
            </form>
        </div>
    </div>
</div>