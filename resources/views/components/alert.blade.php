@props(['title', 'tone' => 'info', 'icon' => null])

@php
    $icon ??= match ($tone) {
        'primary' => 'star',
        'secondary' => 'pencil',
        'success' => 'check',
        'warning' => 'warning',
        'danger' => 'x',
        default => 'info',
    };
@endphp

{{-- Pass :role="false" when the alert already sits inside a live region. --}}
<div {{ $attributes->class(['htp-alert', "htp-is-{$tone}"])->merge(['role' => 'status']) }}>
    <x-line-icon :name="$icon" />
    <div>
        <strong class="htp-alert__title">{{ $title }}</strong>
        {{ $slot }}
    </div>
</div>
