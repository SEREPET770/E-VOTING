@php
    // Nama situs dikelola admin dari menu Pengumuman > Footer.
    $namaSitus =
        app(\App\Repositories\PengaturanRepository::class)->ambil('footer_nama_situs') ?:
        config('app.name', 'CSSMoRA E-Voting Portal');
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

    <title>{{ isset($title) ? $title . ' — ' . $namaSitus : $namaSitus }}</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-background-slate text-slate-900 antialiased font-sans flex flex-col">
    <x-navbar />
    <div class="flex-1">
        {{ $slot }}
    </div>
    <x-footer />
</body>

</html>
