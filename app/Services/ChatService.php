<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChatService
{
    /**
     * Percakapan pelanggan dengan admin ($seller kosong) atau dengan satu toko penjual.
     * Dibuat otomatis saat pertama kali dibutuhkan.
     */
    public function conversationFor(User $customer, ?SellerProfile $seller = null): Conversation
    {
        return Conversation::query()->firstOrCreate(
            [
                'user_id' => $customer->id,
                'store_key' => $seller->id ?? 0,
            ],
            [
                'seller_profile_id' => $seller?->id,
            ],
        );
    }

    /**
     * Kirim pesan. Pesan dianggap dari pelanggan bila pengirimnya pemilik percakapan,
     * selain itu dianggap balasan pihak toko (admin atau penjual).
     * $product (opsional) ditempel sebagai kartu produk pada pesan ini.
     */
    public function send(Conversation $conversation, User $sender, string $body, ?Product $product = null): ChatMessage
    {
        return DB::transaction(function () use ($conversation, $sender, $body, $product): ChatMessage {
            $message = $conversation->messages()->create([
                'sender_id' => $sender->id,
                'product_id' => $product?->id,
                'is_from_customer' => $sender->id === $conversation->user_id,
                'body' => trim($body),
            ]);

            $conversation->forceFill(['last_message_at' => now()])->save();

            return $message;
        });
    }

    /**
     * Tandai pesan dari pihak lawan sebagai sudah dibaca.
     * $asAdmin = true  -> pesan pelanggan ditandai terbaca (dibuka oleh pihak toko: admin atau penjual).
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
     * Jumlah balasan (admin dan semua penjual) yang belum dibaca pelanggan.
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
     * Jumlah pesan pelanggan yang belum dibaca admin. Percakapan dengan toko penjual tidak dihitung.
     */
    public function unreadForAdmin(): int
    {
        return ChatMessage::query()
            ->where('is_from_customer', true)
            ->whereNull('read_at')
            ->whereHas('conversation', fn ($query) => $query->whereNull('seller_profile_id'))
            ->count();
    }

    /**
     * Jumlah pesan pelanggan yang belum dibaca satu toko penjual.
     */
    public function unreadForSeller(SellerProfile $seller): int
    {
        return ChatMessage::query()
            ->where('is_from_customer', true)
            ->whereNull('read_at')
            ->whereHas('conversation', fn ($query) => $query->where('seller_profile_id', $seller->id))
            ->count();
    }
}
