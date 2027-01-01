@props(['href', 'title', 'number', 'progress' => null, 'current' => false, 'questionCount' => null])

@php
    $percent = $progress?->percent ?? 0;
    $isDone = $progress?->isDone() ?? false;
    // The course outline passes the question count. It keeps the number in the circle and puts the details under the title.
    $isOutline = $questionCount !== null;
@endphp

<a
    href="{{ $href }}"
    {{ $attributes->class([
        'flex min-h-19 flex-wrap items-center gap-3 py-2',
        // The outline sits inside the unit's card, so its rows have no border of their own.
        'rounded-md px-4 hover:bg-primary/20' => $isOutline,
        'rounded-md border-2 px-4 hover:border-primary' => ! $isOutline,
        'bg-primary-bg' => $current,
        'bg-surface-muted' => ! $current && $isOutline,
        'border-primary' => $current && ! $isOutline,
        'border-border bg-surface' => ! $current && ! $isOutline,
    ]) }}
>
    <span @class([
        'htp-text-label grid size-10 shrink-0 place-items-center rounded-full',
        'bg-success text-on-success' => $isDone,
        'bg-primary text-on-primary' => $current,
        'bg-surface-muted' => ! $isDone && ! $current && ! $isOutline,
        'bg-surface' => ! $isDone && ! $current && $isOutline,
    ])>
        @if ($isDone && ! $isOutline)
            <x-line-icon name="check" />
        @else
            <span aria-hidden="true">{{ $number }}</span>
        @endif
    </span>

    <span class="flex min-w-0 flex-[1_1_200px] flex-col">
        @if ($isOutline)
            <span class="htp-text-label">{{ $title }}</span>
            <span @class(['htp-text-caption', 'text-success-text' => $isDone, 'text-primary-text' => $current, 'text-ink-muted' => ! $isDone && ! $current])>{{ $questionCount }} câu hỏi @if ($isDone) · Đã xong · <x-points :value="$progress->score" /> điểm @elseif ($current) · Đang học @endif</span>
        @else
            <span @class(['htp-text-caption', 'text-success-text' => $isDone, 'text-primary-text' => $current])>Bài {{ $number }}@if ($isDone) · Đã xong · <x-points :value="$progress->score" /> điểm @elseif ($current) · Đang học @endif</span>
            <span class="htp-text-label">{{ $title }}</span>
        @endif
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
