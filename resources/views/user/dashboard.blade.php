<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard User</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-zinc-50">
    <div class="rounded-xl border bg-white p-8 text-center shadow-sm">
        <h1 class="text-xl font-semibold">Dashboard User (sementara)</h1>
        <p class="mt-2 text-zinc-600">
            {{ auth()->user()->name }} - role: {{ auth()->user()->role->label() }}
        </p>
        <form method="POST" action="{{ route('logout') }}" class="mt-6">
            @csrf
            <button type="submit" class="rounded-lg bg-zinc-900 px-4 py-2 text-white">Keluar</button>
        </form>
    </div>
</body>
</html>