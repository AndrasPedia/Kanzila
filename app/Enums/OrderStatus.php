<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Processing => 'Diproses',
            self::Shipped => 'Dikirim',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Warna badge status (dipakai di tampilan).
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Processing => 'blue',
            self::Shipped => 'indigo',
            self::Completed => 'green',
            self::Cancelled => 'red',
        };
    }

    /**
     * Keterangan default yang tampil di riwayat saat pesanan masuk status ini.
     */
    public function historyNote(): string
    {
        return match ($this) {
            self::Pending => 'Pesanan dibuat',
            self::Processing => 'Pesanan dikonfirmasi dan sedang diproses',
            self::Shipped => 'Pesanan dikirim',
            self::Completed => 'Pesanan selesai',
            self::Cancelled => 'Pesanan dibatalkan',
        };
    }

    /**
     * Status yang boleh dituju dari status ini.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }
}
