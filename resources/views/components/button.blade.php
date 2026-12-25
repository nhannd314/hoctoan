@props(['tone' => 'primary', 'outline' => false, 'href' => null, 'type' => 'button'])

@php
    $classes = ['htp-btn', "htp-is-{$tone}", 'htp-btn--outline' => $outline];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
