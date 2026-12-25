@props(['user'])

{{-- Decorative: always show or announce the name next to it. --}}
@if ($user->avatar)
    <img src="{{ Storage::disk('public')->url($user->avatar) }}" alt="" {{ $attributes->class('shrink-0 rounded-full object-cover') }}>
@else
    <span aria-hidden="true" {{ $attributes->class('htp-text-heading-3 grid shrink-0 place-items-center rounded-full bg-secondary text-on-secondary') }}>{{ Str::of($user->name)->trim()->afterLast(' ')->substr(0, 1)->upper() }}</span>
@endif
