@props(['href', 'title', 'number', 'progress' => null, 'current' => false])

@php
    $percent = $progress?->percent ?? 0;
    $isDone = $progress?->isDone() ?? false;
@endphp

<a
    href="{{ $href }}"
    {{ $attributes->class([
        'flex min-h-19 flex-wrap items-center gap-3 rounded-md border-2 px-4 py-2 hover:border-primary',
        'border-primary bg-primary-bg' => $current,
        'border-border bg-surface' => ! $current,
    ]) }}
>
    <span @class([
        'htp-text-label grid size-10 shrink-0 place-items-center rounded-full',
        'bg-success text-on-success' => $isDone,
        'bg-primary text-on-primary' => $current,
        'bg-surface-muted' => ! $isDone && ! $current,
    ])>
        @if ($isDone)
            <x-line-icon name="check" />
        @else
            <span aria-hidden="true">{{ $number }}</span>
        @endif
    </span>

    <span class="flex min-w-0 flex-[1_1_200px] flex-col">
        <span @class(['htp-text-caption', 'text-success-text' => $isDone, 'text-primary-text' => $current])>Bài {{ $number }}@if ($isDone) · Đã xong · <x-points :value="$progress->score" /> điểm @elseif ($current) · Đang học @endif</span>
        <span class="htp-text-label">{{ $title }}</span>
    </span>

    <span @class([
        'flex max-w-60 flex-[1_1_180px] items-center gap-3 max-[600px]:ml-13 max-[600px]:max-w-none',
        $isDone ? 'htp-is-success' : 'htp-is-primary',
    ])>
        <span class="htp-progress__track h-3 flex-1" role="progressbar" aria-label="{{ $title }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
            <span class="htp-progress__bar block" style="width: {{ $percent }}%"></span>
        </span>
        <span class="htp-text-label w-14 shrink-0 text-right">{{ $percent }}%</span>
    </span>
</a>
