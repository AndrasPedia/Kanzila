<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

@php($storeLogo = \App\Support\StoreSettings::logoUrl())

@if ($storeLogo)
    <link rel="icon" href="{{ $storeLogo }}">
    <link rel="apple-touch-icon" href="{{ $storeLogo }}">
@else
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
@endif

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>
    try {
        if (localStorage.getItem('flux.appearance') === null) {
            localStorage.setItem('flux.appearance', 'light');
        }
    } catch (e) {}
</script>
@fluxAppearance
