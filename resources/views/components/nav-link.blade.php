@props(['href', 'current' => false])

<a
    href="{{ $href }}"
    @if ($current) aria-current="page" @endif
    {{ $attributes->class('inline-flex min-h-11 items-center decoration-3 underline-offset-8 hover:text-primary-text hover:underline aria-[current]:text-primary-text aria-[current]:underline') }}
>{{ $slot }}</a>
