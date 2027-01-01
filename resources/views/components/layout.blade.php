@props(['title' => null])

<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ? "{$title} | Học Toán Pro" : 'Học Toán Pro' }}</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body id="dau-trang" class="flex min-h-screen flex-col">
        <x-site-header />

        <main {{ $attributes->class('grow') }}>
            {{ $slot }}
        </main>

        <x-site-footer />
    </body>
</html>
