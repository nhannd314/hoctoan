@props(['expression', 'name', 'value' => null, 'decimal' => false, 'state' => null, 'note' => null])

@php
    $isGraded = in_array($state, ['correct', 'wrong'], true);
    $note ??= match ($state) {
        'correct' => 'Đúng rồi!',
        'wrong' => 'Em tính lại nhé',
        default => null,
    };
@endphp

<label {{ $attributes->class(['htp-field', "is-{$state}" => $isGraded]) }}>
    <span class="htp-field__row">
        {{ $expression }} =
        <input
            name="{{ $name }}"
            value="{{ $value }}"
            inputmode="{{ $decimal ? 'decimal' : 'numeric' }}"
            autocomplete="off"
            aria-label="Kết quả của {{ $expression }}"
            @if ($state === 'wrong') aria-invalid="true" @endif
        >
    </span>
    @if ($note)
        <span role="status" class="htp-field__note">
            @if ($isGraded)
                <x-line-icon :name="$state === 'correct' ? 'check' : 'x'" />
            @endif
            {{ $note }}
        </span>
    @endif
</label>
