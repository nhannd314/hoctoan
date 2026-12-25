@props(['href'])

<a href="{{ $href }}" {{ $attributes->class('text-primary-text underline hover:text-primary') }}>{{ $slot }}</a>
