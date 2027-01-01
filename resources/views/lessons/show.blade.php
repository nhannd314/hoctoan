<x-layout :title="$lesson->title">
    <div class="page-container flex flex-col gap-8 pt-4 pb-16">
        <header class="flex flex-col gap-4">
            <x-breadcrumb :links="['Trang chủ' => route('home'), $course->title => route('courses.show', $course)]" :current="$lesson->title" />
            <h1 class="htp-text-heading-1">{{ $lesson->title }}</h1>
            <p class="htp-text-caption text-ink-muted">Chương {{ $unitNumber }}: {{ $unit->title }} · Bài {{ $number }}/{{ $results['total'] }}</p>
            @if (auth()->user()->isAdmin())
                <x-button outline class="self-start" :href="\App\Filament\Resources\Lessons\LessonResource::getUrl('edit', ['record' => $lesson], panel: 'admin')">Sửa bài học</x-button>
            @endif
        </header>

        <div class="flex flex-wrap items-start gap-8">
            <article class="flex min-w-0 flex-[999_1_520px] flex-col gap-8">
                @if ($content = $lesson->renderedContent())
                    <x-card class="flex flex-col gap-12">
                        {{-- Sanitized by Lesson::renderedContent(). --}}
                        <div class="lesson-content">{!! $content !!}</div>

                        <div class="border-t-2 border-border pt-8">
                            @if ($hasQuestions)
                                <x-practice-start :course="$course" :lesson="$lesson" />
                            @else
                                <x-alert title="Phần ôn tập đang được chuẩn bị">Em quay lại sau nhé.</x-alert>
                            @endif
                        </div>
                    </x-card>
                @elseif ($hasQuestions)
                    <x-card>
                        <x-practice-start :course="$course" :lesson="$lesson" />
                    </x-card>
                @else
                    <x-alert title="Nội dung đang được chuẩn bị">Em xem bài khác trước nhé.</x-alert>
                @endif

                <nav aria-label="Chuyển bài học" class="flex flex-wrap justify-between gap-3">
                    @if ($previousLesson)
                        <x-button outline :href="route('courses.lessons.show', [$course, $previousLesson])">Xem bài trước</x-button>
                    @endif
                    @if ($nextLesson)
                        <x-button outline class="ml-auto" :href="route('courses.lessons.show', [$course, $nextLesson])">Học bài tiếp theo</x-button>
                    @else
                        <x-button outline class="ml-auto" :href="route('courses.show', $course)">Xem lại khóa học</x-button>
                    @endif
                </nav>
            </article>

            <x-course-results :course="$course" :lesson="$lesson" :user="auth()->user()" :results="$results" />
        </div>
    </div>
</x-layout>
