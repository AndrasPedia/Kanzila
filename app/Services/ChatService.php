<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChatService
{
    /**
     * Percakapan milik pelanggan; dibuat otomatis saat pertama kali dibutuhkan.
     */
    public function conversationFor(User $customer): Conversation
    {
        return $customer->conversation()->firstOrCreate();
    }

    /**
     * Kirim pesan. Pesan dianggap dari pelanggan bila pengirimnya pemilik percakapan,
     * selain itu dianggap balasan toko.
     */
    public function send(Conversation $conversation, User $sender, string $body): ChatMessage
    {
        return DB::transaction(function () use ($conversation, $sender, $body): ChatMessage {
            $message = $conversation->messages()->create([
                'sender_id' => $sender->id,
                'is_from_customer' => $sender->id === $conversation->user_id,
                'body' => trim($body),
            ]);

            $conversation->forceFill(['last_message_at' => now()])->save();

            return $message;
        });
    }

    /**
     * Tandai pesan dari pihak lawan sebagai sudah dibaca.
     * $asAdmin = true  -> pesan pelanggan ditandai terbaca (dibuka oleh admin).
     * $asAdmin = false -> balasan toko ditandai terbaca (dibuka oleh pelanggan).
     */
    public function markRead(Conversation $conversation, bool $asAdmin): int
    {
        return $conversation->messages()
            ->where('is_from_customer', $asAdmin)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Jumlah balasan toko yang belum dibaca pelanggan.
     */
    public function unreadForCustomer(User $customer): int
    {
        return ChatMessage::query()
            ->where('is_from_customer', false)
            ->whereNull('read_at')
            ->whereHas('conversation', fn ($query) => $query->where('user_id', $customer->id))
            ->count();
    }

    /**
     * Jumlah pesan pelanggan yang belum dibaca admin, di semua percakapan.
     */
    public function unreadForAdmin(): int
    {
        return ChatMessage::query()
            ->where('is_from_customer', true)
            ->whereNull('read_at')
            ->count();
    }
}
