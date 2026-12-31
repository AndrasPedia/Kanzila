<?php

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.admin')] #[Title('Pesan')] class extends Component {
    #[Url(as: 'c')]
    public ?int $conversationId = null;

    public string $search = '';

    public string $body = '';

    public function mount(): void
    {
        $this->markRead();
    }

    /**
     * Percakapan yang sedang dibuka (null bila tidak ada atau ID tidak ditemukan).
     */
    #[Computed]
    public function selected(): ?Conversation
    {
        if ($this->conversationId === null) {
            return null;
        }

        return Conversation::query()->with('user')->whereNull('seller_profile_id')->find($this->conversationId);
    }

    /**
     * Daftar percakapan yang sudah punya pesan, terbaru di atas.
     *
     * @return Collection<int, Conversation>
     */
    #[Computed]
    public function conversations(): Collection
    {
        return Conversation::query()
            ->with('user')
            ->whereNull('seller_profile_id')
            ->whereNotNull('last_message_at')
            ->when($this->search !== '', fn ($query) => $query->whereHas('user', fn ($user) => $user
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('email', 'like', '%'.$this->search.'%')))
            ->withCount(['messages as unread_count' => fn ($query) => $query
                ->where('is_from_customer', true)
                ->whereNull('read_at')])
            ->addSelect(['last_body' => ChatMessage::query()
                ->select('body')
                ->whereColumn('conversation_id', 'conversations.id')
                ->latest('id')
                ->limit(1)])
            ->latest('last_message_at')
            ->limit(50)
            ->get();
    }

    /**
     * 100 pesan terbaru dari percakapan yang dibuka, dari yang paling lama.
     *
     * @return Collection<int, ChatMessage>
     */
    #[Computed]
    public function messages(): Collection
    {
        $conversation = $this->selected;

        if ($conversation === null) {
            return new Collection();
        }

        return $conversation->messages()
            ->with('product')
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();
    }

    public function open(int $id): void
    {
        $this->conversationId = $id;
        $this->reset('body');
        $this->markRead();
    }

    public function close(): void
    {
        $this->conversationId = null;
        $this->reset('body');
    }

    /**
     * Tandai pesan pelanggan di percakapan yang dibuka sebagai sudah dibaca.
     */
    public function markRead(): void
    {
        $conversation = $this->selected;

        if ($conversation !== null && app(ChatService::class)->markRead($conversation, asAdmin: true) > 0) {
            $this->dispatch('chat-read');
        }
    }

    public function reply(): void
    {
        $conversation = $this->selected;

        if ($conversation === null) {
            return;
        }

        $this->body = trim($this->body);

        $this->validate(
            ['body' => ['required', 'string', 'max:1000']],
            [],
            ['body' => 'Balasan'],
        );

        /** @var User $admin */
        $admin = Auth::user();

        app(ChatService::class)->send($conversation, $admin, $this->body);

        $this->reset('body');
        $this->dispatch('chat-scroll');
    }
}; ?>

<div wire:poll.5s.visible="markRead" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    {{-- Daftar percakapan.
         HP: kartu dipasang fixed memenuhi layar di bawah header; hanya daftarnya yang bisa digulir.
         Desktop (lg): kartu biasa di dalam grid. --}}
    <div @class([
        'min-w-0 lg:col-span-1',
        'hidden lg:block' => $this->selected,
        'fixed inset-x-3 bottom-3 top-[4.5rem] z-[4] lg:static lg:z-auto' => ! $this->selected,
    ])>
        <div class="flex h-full flex-col overflow-hidden rounded-xl border border-blue-100 bg-white lg:flex lg:h-[calc(100svh-9rem)] lg:min-h-[26rem] dark:border-zinc-700 dark:bg-zinc-900">
            <div class="shrink-0 border-b border-zinc-200 p-4 dark:border-zinc-700">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="Cari nama atau email..."
                />
            </div>

            <div class="min-h-0 flex-1 divide-y divide-zinc-200 overflow-y-auto overscroll-contain dark:divide-zinc-700">
                @forelse ($this->conversations as $conversation)
                    <button
                        type="button"
                        wire:click="open({{ $conversation->id }})"
                        wire:key="conv-{{ $conversation->id }}"
                        @class([
                            'flex w-full items-start gap-3 px-4 py-3 text-start transition hover:bg-zinc-50 dark:hover:bg-zinc-800',
                            'bg-zinc-100 dark:bg-zinc-800' => $conversationId === $conversation->id,
                        ])
                    >
                        <flux:avatar :name="$conversation->user->name" size="sm" />

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $conversation->user->name }}</span>
                                <span class="shrink-0 text-xs text-zinc-500">{{ $conversation->last_message_at?->diffForHumans(short: true) }}</span>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm text-zinc-500">{{ \Illuminate\Support\Str::limit($conversation->last_body, 40) }}</span>

                                @if ($conversation->unread_count > 0)
                                    <flux:badge color="red" size="sm">{{ $conversation->unread_count }}</flux:badge>
                                @endif
                            </div>
                        </div>
                    </button>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-zinc-500">
                        {{ $search !== '' ? 'Tidak ada percakapan yang cocok.' : 'Belum ada pesan dari pelanggan.' }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Isi percakapan. Cara kerjanya sama dengan daftar di atas. --}}
    <div @class([
        'min-w-0 lg:col-span-2',
        'hidden lg:block' => ! $this->selected,
        'fixed inset-x-3 bottom-3 top-[4.5rem] z-[4] lg:static lg:z-auto' => $this->selected,
    ])>
        @if ($this->selected)
            <div
                wire:key="thread-{{ $this->selected->id }}"
                class="flex h-full flex-col overflow-hidden rounded-xl border border-blue-100 bg-white lg:flex lg:h-[calc(100svh-9rem)] lg:min-h-[26rem] dark:border-zinc-700 dark:bg-zinc-900"
            >
                <div class="flex shrink-0 items-center gap-2 border-b border-zinc-200 px-3 py-3 sm:gap-3 sm:px-5 sm:py-4 dark:border-zinc-700">
                    <flux:button class="shrink-0 lg:hidden" size="sm" icon="arrow-left" variant="ghost" wire:click="close" aria-label="Kembali" />

                    <flux:avatar class="shrink-0" :name="$this->selected->user->name" />

                    <div class="min-w-0 flex-1">
                        <flux:heading size="lg" class="truncate">{{ $this->selected->user->name }}</flux:heading>
                        <flux:text class="truncate text-sm">{{ $this->selected->user->email }}</flux:text>
                    </div>

                    <div class="shrink-0">
                        <div class="sm:hidden">
                            <flux:button size="sm" icon="user" :href="route('admin.users.show', $this->selected->user)" wire:navigate title="Pelanggan" aria-label="Pelanggan" />
                        </div>

                        <div class="hidden sm:block">
                            <flux:button size="sm" icon="user" :href="route('admin.users.show', $this->selected->user)" wire:navigate>Pelanggan</flux:button>
                        </div>
                    </div>
                </div>

                <div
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
                    class="min-h-0 flex-1 space-y-3 overflow-y-auto overscroll-contain px-3 py-4 sm:px-5 "
                >
                    @foreach ($this->messages as $message)
                        <div
                            wire:key="msg-{{ $message->id }}"
                            @class(['flex', 'justify-end' => ! $message->is_from_customer])
                        >
                            <div class="min-w-0 max-w-[85%] sm:max-w-[80%]">
                                @if ($message->product)
                                    <x-chat.product-card :product="$message->product" class="mb-1" />
                                @endif
                                <div @class([
                                    'whitespace-pre-line rounded-2xl px-4 py-2 text-sm [overflow-wrap:anywhere]',
                                    'rounded-bl-sm bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100' => $message->is_from_customer,
                                    'rounded-br-sm bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' => ! $message->is_from_customer,
                                ])>{{ $message->body }}</div>

                                <div @class([
                                    'mt-1 text-xs text-zinc-500',
                                    'text-end' => ! $message->is_from_customer,
                                ])>
                                    {{ $message->created_at->format('d/m/Y H:i') }}
                                    @unless ($message->is_from_customer)
                                        &middot; {{ $message->read_at ? 'Dibaca' : 'Terkirim' }}
                                    @endunless
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <form wire:submit="reply" class="shrink-0 border-t border-zinc-200 p-3 sm:p-4 dark:border-zinc-700" novalidate>
                    <div class="flex items-end gap-2 sm:gap-3">
                        <div class="min-w-0 flex-1">
                            <flux:textarea
                                wire:model="body"
                                rows="1"
                                resize="none"
                                style="field-sizing: content; min-height: 2.5rem; max-height: 10rem; padding-block: 0.4375rem; overflow-y: auto;"
                                placeholder="Tulis balasan..."
                                x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.reply() }"
                            />
                        </div>

                        <div class="shrink-0">
                            <div class="sm:hidden">
                                <flux:button type="submit" variant="primary" icon="paper-airplane" wire:loading.attr="disabled" wire:target="reply" title="Balas" aria-label="Balas" />
                            </div>

                            <div class="hidden sm:block">
                                <flux:button type="submit" variant="primary" icon="paper-airplane" wire:loading.attr="disabled" wire:target="reply">Balas</flux:button>
                            </div>
                        </div>
                    </div>

                    <flux:error name="body" class="mt-2" />
                </form>
            </div>
        @else
            <x-admin.panel>
                <div class="flex h-64 flex-col items-center justify-center text-center">
                    <flux:icon name="chat-bubble-left-right" class="size-10 text-zinc-400" />
                    <flux:text class="mt-3">Pilih percakapan di sebelah kiri untuk mulai membalas.</flux:text>
                </div>
            </x-admin.panel>
        @endif
    </div>
</div>