@props(['attempt', 'course', 'lesson'])

@php
    $correctPercent = $attempt->correct_count / $attempt->total_questions * 100;
    $praise = match (true) {
        $correctPercent >= 100 => 'Tuyệt vời, em đúng hết!',
        $correctPercent >= 70 => 'Giỏi lắm!',
        default => 'Em cố gắng lên nhé!',
    };
    $bonus = $attempt->time_bonus_percent;
    $answersToReview = $attempt->answers()->where('is_correct', false)->whereHas('question')->with('question')->oldest('id')->get();
@endphp

<div {{ $attributes->class('flex flex-col gap-8') }}>
    <div class="flex flex-col gap-1 text-center">
        <h2 class="htp-text-heading-1">{{ $praise }}</h2>
        <p class="text-ink-muted">Em đã làm xong phần ôn tập của bài này.</p>
    </div>

    <div class="flex flex-col gap-3 text-center">
        <dl class="grid grid-cols-3 gap-3">
            @foreach (['điểm' => 'score', 'câu đúng' => 'correct', 'thời gian' => 'time'] as $label => $stat)
                <div class="flex flex-col-reverse rounded-md bg-primary-bg px-1 py-4">
                    <dt class="htp-text-caption">{{ $label }}</dt>
                    <dd class="htp-text-heading-2 text-primary-text">
                        @switch($stat)
                            @case('score')
                                <x-points :value="$attempt->score" />
                                @break
                            @case('correct')
                                {{ $attempt->correct_count }}/{{ $attempt->total_questions }}
                                @break
                            @case('time')
                                {{ sprintf('%02d:%02d', intdiv($attempt->duration_seconds, 60), $attempt->duration_seconds % 60) }}
                                @break
                        @endswitch
                    </dd>
                </div>
            @endforeach
        </dl>
        @if ($bonus > 0)
            <p>Em làm nhanh nên được cộng thêm {{ $bonus }}% điểm.</p>
        @elseif ($bonus < 0 && $attempt->correct_count > 0)
            <p>Em làm lâu hơn thời gian chuẩn nên bị trừ {{ abs($bonus) }}% điểm.</p>
        @endif
    </div>

    @if ($answersToReview->isNotEmpty())
        <div>
            <h3 class="htp-text-heading-3 mb-2">Câu cần xem lại</h3>
            <ul class="wrap-anywhere">
                @foreach ($answersToReview as $answer)
                    <li class="border-t-2 border-border py-3">
                        {{-- Sanitized by Question::renderedContent(). --}}
                        <div class="htp-text-label question-content">{!! $answer->question->renderedContent() !!}</div>
                        <p>Em trả lời <strong class="font-semibold text-danger">{{ $answer->answer }}</strong>, đáp án là <strong class="font-semibold text-success">{{ $answer->question->correctAnswers()[0] }}</strong>. {{ $answer->question->explanation }}</p>
                        @if ($image = collect($answer->question->answers)->firstWhere('is_correct', true)['image'] ?? null)
                            <img src="{{ \App\Models\Question::imageUrl($image) }}" alt="Hình của đáp án đúng" class="mt-2 max-h-30 max-w-full">
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-wrap justify-center gap-3">
        <x-button :href="route('courses.show', $course)">Về khóa học</x-button>
        <x-button outline :href="route('courses.lessons.practice.create', [$course, $lesson])">Làm lại</x-button>
    </div>
</div>
