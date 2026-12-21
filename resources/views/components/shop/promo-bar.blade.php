@php
    $text = \App\Support\StoreSettings::promoText();
    $link = \App\Support\StoreSettings::get('promo_link');
    $tag = $link ? 'a' : 'div';
@endphp

@if (\App\Support\StoreSettings::promoEnabled() && $text !== '')
    <style>
        @keyframes promo-marquee {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }

        .promo-marquee__track {
            animation: promo-marquee 30s linear infinite;
        }

        .promo-marquee:hover .promo-marquee__track {
            animation-play-state: paused;
        }

        /* Pengguna yang meminta gerakan dikurangi: teks diam, hanya satu salinan. */
        @media (prefers-reduced-motion: reduce) {
            .promo-marquee__track {
                animation: none;
            }

            .promo-marquee__group:nth-child(2),
            .promo-marquee__item[aria-hidden="true"] {
                display: none;
            }
        }
    </style>

    <{{ $tag }}
        @if ($link) href="{{ $link }}" @endif
        class="promo-marquee block overflow-hidden bg-blue-950 py-2 text-xs text-white {{ $link ? 'transition hover:bg-blue-900' : '' }}"
    >
        <div class="promo-marquee__track flex w-max">
            @foreach ([false, true] as $isCopy)
                <div class="promo-marquee__group flex min-w-[100vw] shrink-0 items-center justify-around gap-12 whitespace-nowrap px-6">
                    @foreach (range(1, 4) as $repeat)
                        <span
                            class="promo-marquee__item"
                            @if ($isCopy || ! $loop->first) aria-hidden="true" @endif
                        >{{ $text }}</span>
                    @endforeach
                </div>
            @endforeach
        </div>
    </{{ $tag }}>
@endif