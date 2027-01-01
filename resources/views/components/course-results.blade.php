{{-- With a lesson, the points, rank and leaderboard in $results are about that lesson only. --}}
@props(['course', 'user', 'results', 'lesson' => null])

@php
    [
        'percent' => $percent,
        'doneCount' => $doneCount,
        'total' => $total,
        'points' => $points,
        'averageScore' => $averageScore,
        'rank' => $rank,
        'nextRank' => $nextRank,
        'pointsToNextRank' => $pointsToNextRank,
        'leaderboard' => $leaderboard,
    ] = $results;
    $rows = $leaderboard->map(fn ($row): array => [
        'rank' => $leaderboard->where('points', '>', $row->points)->count() + 1,
        'name' => $row->user->name,
        'points' => $row->points,
        'isMe' => $row->user_id === $user->id,
    ]);

    if ($rank !== null && ! $rows->contains('isMe', true)) {
        $rows->push(['rank' => $rank, 'name' => $user->name, 'points' => $points, 'isMe' => true]);
    }
@endphp

<aside
    aria-label="Kết quả của em"
    {{ $attributes->class('sticky top-6 max-w-[340px] flex-[1_1_324px] max-[960px]:static max-[960px]:max-w-none divide-y-2 divide-border rounded-lg border-2 border-border bg-surface') }}
>
    <div class="flex items-center gap-3 p-6">
        <x-avatar :user="$user" class="size-14" />
        <div class="min-w-0 wrap-anywhere">
            <h2 class="htp-text-heading-3">{{ $user->name }}</h2>
            <p class="htp-text-caption text-ink-muted">{{ $course->title }}</p>
        </div>
    </div>

    <div class="flex flex-col gap-2 p-6">
        <div class="htp-progress htp-is-primary">
            <div class="htp-progress__head"><h3 class="htp-text-label">Tiến độ</h3><span>{{ $percent }}%</span></div>
            <div class="htp-progress__track" role="progressbar" aria-label="Tiến độ khóa học" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                <div class="htp-progress__bar" style="width: {{ $percent }}%"></div>
            </div>
        </div>
        <p class="htp-text-caption text-ink-muted">Đã xong {{ $doneCount }}/{{ $total }} bài</p>
    </div>

    <div class="grid grid-cols-2 gap-4 p-6">
        <div>
            <h3 class="htp-text-label">Điểm số</h3>
            <p class="htp-text-heading-1 text-primary-text"><x-points :value="$points" /></p>
            <p class="htp-text-caption text-ink-muted">@if ($points > 0 && $lesson) trong bài này @elseif ($points > 0) <x-points :value="$averageScore" /> điểm/bài @else Em chưa có điểm @endif</p>
        </div>
        <div>
            <h3 class="htp-text-label">Thứ hạng</h3>
            <p class="htp-text-heading-1 text-primary-text">{{ $rank ?? '–' }}</p>
            <p class="htp-text-caption text-ink-muted">{{ $rank ? ($lesson ? 'trong bài này' : 'trong khóa học') : 'Em chưa có hạng' }}</p>
        </div>
    </div>

    <div class="px-3 py-6">
        <h3 class="htp-text-label mx-3 mb-2">{{ $lesson ? 'Bảng xếp hạng bài này' : 'Bảng xếp hạng' }}</h3>
        @if ($rows->isEmpty())
            <p class="mx-3 text-ink-muted">Chưa có bạn nào có điểm.</p>
        @else
            <ol>
                @foreach ($rows as $row)
                    <li @class(['flex items-center gap-3 rounded-sm px-3 py-2', 'bg-primary-bg' => $row['isMe']])>
                        <span class="htp-text-label min-w-6 shrink-0">{{ $row['rank'] }}</span>
                        <span @class(['min-w-0 flex-1 wrap-anywhere', 'font-semibold' => $row['isMe']])>{{ $row['name'] }}{{ $row['isMe'] ? ' (em)' : '' }}</span>
                        <span class="htp-text-label"><x-points :value="$row['points']" /></span>
                    </li>
                @endforeach
            </ol>
        @endif
        @if ($nextRank)
            <p class="htp-text-caption mx-3 mt-3 text-ink-muted">Thêm <x-points :value="$pointsToNextRank" /> điểm nữa là em lên hạng&nbsp;{{ $nextRank }}.</p>
        @endif
    </div>
</aside>
