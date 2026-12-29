@props(['href', 'current' => false, 'pill' => false])

@php
    $classes = [
        'inline-flex min-h-11 items-center transition-colors hover:text-primary-text aria-[current]:text-primary-text',
        'rounded-full px-4 text-ink-muted hover:bg-surface-muted aria-[current]:bg-primary-bg max-[540px]:px-2 max-[370px]:px-1' => $pill,
    ];
@endphp

<a
    href="{{ $href }}"
    @if ($current) aria-current="page" @endif
    {{ $attributes->class($classes) }}
>{{ $slot }}</a>
