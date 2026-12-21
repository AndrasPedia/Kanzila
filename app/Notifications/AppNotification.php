<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi di dalam website. Jenisnya (kelas turunan) menentukan kotak masuk
 * mana yang menampilkannya: pembeli atau penjual.
 */
abstract class AppNotification extends Notification
{
    /**
     * @param  string  $url  alamat relatif di website ini, misalnya /orders/5
     */
    public function __construct(
        public string $title,
        public string $message,
        public string $url,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}
