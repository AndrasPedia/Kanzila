@props(['imageClass' => 'size-8', 'nameClass' => '', 'hideNameOnMobile' => false])

@php($logo = \App\Support\StoreSettings::logoUrl())

<span {{ $attributes->class('inline-flex items-center gap-2') }}>
    @if ($logo)
        <img src="{{ $logo }}" alt="{{ config('app.name') }}" class="{{ $imageClass }} shrink-0 rounded-md object-contain">
    @endif

    <span @class([$nameClass, 'hidden sm:inline' => $logo && $hideNameOnMobile])>{{ config('app.name') }}</span>
</span>