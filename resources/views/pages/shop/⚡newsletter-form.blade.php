<?php

use App\Models\NewsletterSubscriber;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public string $variant = 'section';

    public string $email = '';

    public bool $subscribed = false;

    public function subscribe(): void
    {
        $key = 'newsletter:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', 'Terlalu banyak percobaan. Coba lagi sebentar lagi.');

            return;
        }

        RateLimiter::hit($key, 60);

        $this->email = Str::lower(trim($this->email));

        $this->validate(
            ['email' => ['required', 'email', 'max:190']],
            [],
            ['email' => 'Alamat email'],
        );

        try {
            NewsletterSubscriber::query()->firstOrCreate(
                ['email' => $this->email],
                ['subscribed_at' => now()],
            );
        } catch (UniqueConstraintViolationException) {
            // Dua permintaan bersamaan dengan email yang sama: anggap sudah terdaftar.
        }

        // Pesan yang sama untuk email baru maupun yang sudah ada,
        // supaya formulir tidak bisa dipakai untuk mengecek daftar pelanggan.
        $this->reset('email');
        $this->subscribed = true;
    }
}; ?>

<div>
    @if ($variant === 'footer')
        <div class="mt-5">
            <p class="text-sm font-semibold text-blue-950 dark:text-white">Kabar dan promo lewat email</p>

            @if ($subscribed)
                <p class="mt-2 text-sm font-medium text-blue-800 dark:text-blue-400">Terima kasih, kamu sudah terdaftar.</p>
            @else
                <form wire:submit="subscribe" novalidate class="mt-2">
                    <div class="flex gap-2">
                        <input
                            type="email"
                            wire:model="email"
                            placeholder="Alamat email"
                            aria-label="Alamat email"
                            autocomplete="email"
                            class="h-10 min-w-0 flex-1 rounded-full border border-slate-300 bg-white px-4 text-sm text-blue-950 placeholder:text-slate-400 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200"
                        >
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="subscribe"
                            class="h-10 rounded-full bg-blue-800 px-5 text-sm font-semibold text-white transition hover:bg-blue-900 disabled:opacity-60"
                        >
                            Daftar
                        </button>
                    </div>

                    @error('email')
                        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </form>
            @endif
        </div>
    @else
        <section class="grid items-center gap-8 rounded-3xl bg-blue-950 px-6 py-12 text-white sm:px-10 lg:grid-cols-2">
            <h2 class="text-3xl font-semibold leading-tight">Dapatkan artikel terbaru lewat email.</h2>

            @if ($subscribed)
                <p class="text-lg font-medium text-blue-100">Terima kasih, kamu sudah terdaftar. Artikel terbaru akan kami kabarkan.</p>
            @else
                <form wire:submit="subscribe" novalidate>
                    <label for="newsletter-email" class="text-xs font-medium text-blue-100">Alamat email</label>

                    <div class="mt-2 flex flex-col gap-3 sm:flex-row">
                        <input
                            id="newsletter-email"
                            type="email"
                            wire:model="email"
                            placeholder="nama@email.com"
                            autocomplete="email"
                            class="h-12 min-w-0 flex-1 rounded-full border-0 bg-white px-5 text-sm text-blue-950 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-400"
                        >
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="subscribe"
                            class="h-12 rounded-full bg-blue-800 px-7 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60"
                        >
                            Berlangganan
                        </button>
                    </div>

                    @error('email')
                        <p class="mt-2 text-sm text-red-300">{{ $message }}</p>
                    @enderror
                </form>
            @endif
        </section>
    @endif
</div>