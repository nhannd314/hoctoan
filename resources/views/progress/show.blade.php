<x-layout title="Tiến độ học">
    <section class="bg-secondary-bg">
        <div class="page-container flex flex-col gap-3 py-8">
            <h1 class="htp-text-heading-1">Tiến độ học</h1>
            <p class="text-ink-muted">Những bài em đã ôn tập gần đây.</p>
        </div>
    </section>

    <div class="page-container flex flex-col gap-8 pt-8 pb-16">
        <dl class="grid grid-cols-3 gap-3">
            @foreach (['bài đã xong' => $doneCount, 'điểm' => $points, 'lần ôn tập' => $attemptCount] as $label => $value)
                <div class="flex flex-col-reverse rounded-md bg-primary-bg px-2 py-4 text-center">
                    <dt class="htp-text-caption">{{ $label }}</dt>
                    <dd class="htp-text-heading-2 text-primary-text"><x-points :value="$value" /></dd>
                </div>
            @endforeach
        </dl>

        <div class="flex flex-col gap-4">
            <h2 class="htp-text-heading-3">Bài học gần đây</h2>

            @forelse ($recentLessons as $item)
                <div class="flex flex-col gap-1">
                    <p class="htp-text-caption flex flex-wrap justify-between gap-x-4 text-ink-muted">
                        <span>{{ $item['course']->title }} · Chương {{ $item['unitNumber'] }}: {{ $item['unit']->title }}</span>
                        <time datetime="{{ $item['practicedAt']->toIso8601String() }}">
                            @if ($item['practicedAt']->isToday())
                                Hôm nay, {{ $item['practicedAt']->format('H:i') }}
                            @elseif ($item['practicedAt']->isYesterday())
                                Hôm qua, {{ $item['practicedAt']->format('H:i') }}
                            @else
                                {{ $item['practicedAt']->format('d/m/Y') }}
                            @endif
                        </time>
                    </p>
                    <x-lesson-link
                        :href="route('courses.lessons.show', [$item['course'], $item['lesson']])"
                        :title="$item['lesson']->title"
                        :number="$item['number']"
                        :progress="$item['progress']"
                    />
                </div>
            @empty
                <x-card class="flex flex-col items-center gap-4 text-center">
                    <p>Em chưa ôn tập bài nào. Chọn một khóa học để bắt đầu nhé!</p>
                    <x-button :href="route('home').'#khoa-hoc'">Xem khóa học</x-button>
                </x-card>
            @endforelse
        </div>
    </div>
</x-layout>
