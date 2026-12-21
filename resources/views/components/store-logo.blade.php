@props(['imageClass' => 'size-8', 'nameClass' => ''])

@php($logo = \App\Support\StoreSettings::logoUrl())

<span {{ $attributes->class('inline-flex items-center gap-2') }}>
    @if ($logo)
        <img src="{{ $logo }}" alt="" class="{{ $imageClass }} shrink-0 rounded-md object-contain">
    @endif

    <span class="{{ $nameClass }}">{{ config('app.name') }}</span>
</span>