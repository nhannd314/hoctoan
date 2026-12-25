@props(['title' => null])

<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ? "{$title} | Học Toán Pro" : 'Học Toán Pro' }}</title>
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
