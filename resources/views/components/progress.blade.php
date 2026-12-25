@props(['label', 'value', 'max', 'unit' => 'câu'])

@php
    $max = max(0, (int) $max);
    $value = min(max(0, (int) $value), $max);
    $isComplete = $max > 0 && $value === $max;
@endphp

<div {{ $attributes->class(['htp-progress', $isComplete ? 'htp-is-success' : 'htp-is-primary']) }}>
    <div class="htp-progress__head">
        <span>{{ $label }}</span>
        <span class="shrink-0">{{ $value }}/{{ $max }} {{ $unit }}</span>
    </div>
    <div
        class="htp-progress__track"
        role="progressbar"
        aria-label="{{ $label }}"
        aria-valuemin="0"
        aria-valuemax="{{ $max }}"
        aria-valuenow="{{ $value }}"
    >
        <div class="htp-progress__bar" style="width: {{ $max > 0 ? round($value / $max * 100, 2) : 0 }}%"></div>
    </div>
</div>
