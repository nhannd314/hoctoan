@props(['links', 'current'])

<nav aria-label="Đường dẫn trang" {{ $attributes->class('htp-text-caption') }}>
    <ol class="flex flex-wrap items-center gap-x-2">
        @foreach ($links as $label => $url)
            <li class="flex items-center gap-2">
                <x-nav-link :href="$url">{{ $label }}</x-nav-link>
                <span aria-hidden="true" >/</span>
            </li>
        @endforeach
        <li aria-current="page">{{ $current }}</li>
    </ol>
</nav>
