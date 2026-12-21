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

<div wire:poll.5s.visible="markRead" class="grid gap-4 lg:grid-cols-3">
    {{-- Daftar percakapan --}}
    <div @class(['lg:col-span-1', 'hidden lg:block' => $this->selected])>
        <x-admin.panel flush>
            <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="Cari nama atau email..."
                />
            </div>

            <div class="max-h-[36rem] divide-y divide-zinc-200 overflow-y-auto dark:divide-zinc-700">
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
        </x-admin.panel>
    </div>

    {{-- Isi percakapan --}}
    <div @class(['lg:col-span-2', 'hidden lg:block' => ! $this->selected])>
        @if ($this->selected)
            <x-admin.panel flush wire:key="thread-{{ $this->selected->id }}">
                <div class="flex items-center gap-3 border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <flux:button class="lg:hidden" size="sm" icon="arrow-left" variant="ghost" wire:click="close" />

                    <flux:avatar :name="$this->selected->user->name" />

                    <div class="min-w-0 flex-1">
                        <flux:heading size="lg" class="truncate">{{ $this->selected->user->name }}</flux:heading>
                        <flux:text class="truncate text-sm">{{ $this->selected->user->email }}</flux:text>
                    </div>

                    <flux:button size="sm" icon="user" :href="route('admin.users.show', $this->selected->user)" wire:navigate>
                        Pelanggan
                    </flux:button>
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
                    class="h-[28rem] space-y-3 overflow-y-auto px-5 py-4"
                >
                    @foreach ($this->messages as $message)
                        <div
                            wire:key="msg-{{ $message->id }}"
                            @class(['flex', 'justify-end' => ! $message->is_from_customer])
                        >
                            <div class="max-w-[80%]">
                                <div @class([
                                    'whitespace-pre-line break-words rounded-2xl px-4 py-2 text-sm',
                                    'rounded-bl-sm bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100' => $message->is_from_customer,
                                    'rounded-br-sm bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' => ! $message->is_from_customer,
                                ])>{{ $message->body }}</div>

                                <div @class([
                                    'mt-1 text-xs text-zinc-500',
                                    'text-end' => ! $message->is_from_customer,
                                ])>
                                    {{ $message->created_at->format('d/m/Y H:i') }}
                                    @unless ($message->is_from_customer)
                                        · {{ $message->read_at ? 'Dibaca' : 'Terkirim' }}
                                    @endunless
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <form wire:submit="reply" class="border-t border-zinc-200 p-4 dark:border-zinc-700" novalidate>
                    <div class="flex items-end gap-3">
                        <div class="flex-1">
                            <flux:textarea
                                wire:model="body"
                                rows="2"
                                resize="none"
                                placeholder="Tulis balasan..."
                                x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.reply() }"
                            />
                        </div>

                        <flux:button type="submit" variant="primary" icon="paper-airplane" wire:loading.attr="disabled" wire:target="reply">
                            Balas
                        </flux:button>
                    </div>
                </form>
            </x-admin.panel>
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