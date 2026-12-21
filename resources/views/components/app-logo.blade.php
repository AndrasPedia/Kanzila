@props([
    'sidebar' => false,
])

@php($logoUrl = \App\Support\StoreSettings::logoUrl())

@if($sidebar)
    <flux:sidebar.brand :name="config('app.name', 'Laravel')" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center overflow-hidden rounded-md {{ $logoUrl ? 'bg-white' : 'bg-accent-content text-accent-foreground' }}">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="" class="size-full object-contain">
            @else
                <x-app-logo-icon class="size-5 fill-current text-white dark:text-black" />
            @endif
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand :name="config('app.name', 'Laravel')" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center overflow-hidden rounded-md {{ $logoUrl ? 'bg-white' : 'bg-accent-content text-accent-foreground' }}">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="" class="size-full object-contain">
            @else
                <x-app-logo-icon class="size-5 fill-current text-white dark:text-black" />
            @endif
        </x-slot>
    </flux:brand>
@endif