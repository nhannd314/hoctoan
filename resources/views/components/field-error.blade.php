@props(['when'])

{{-- "when" is an Alpine expression from the surrounding form. --}}
<template x-if="{{ $when }}">
    <p {{ $attributes->class('flex items-center gap-2 text-[16px]/6 font-semibold text-danger-text') }}>
        <x-line-icon name="x" />
        {{ $slot }}
    </p>
</template>
