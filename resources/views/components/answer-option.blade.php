@props(['name', 'value', 'letter', 'state' => null, 'checked' => false])

@php
    $isGraded = in_array($state, ['correct', 'wrong'], true);
@endphp

<label {{ $attributes->class(['htp-answer', "is-{$state}" => $isGraded]) }}>
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($checked) @disabled($isGraded)>
    <span class="htp-answer__key">{{ $letter }}</span>
    <span>{{ $slot }}</span>
    @if ($isGraded)
        <span class="ml-auto flex shrink-0 items-center gap-2">
            {{ $state === 'correct' ? 'Đúng' : 'Chưa đúng' }}
            <x-line-icon :name="$state === 'correct' ? 'check' : 'x'" />
        </span>
    @endif
</label>
