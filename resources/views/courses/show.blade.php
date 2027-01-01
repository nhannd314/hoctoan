@php
    $hasStarted = $progress->isNotEmpty();
    $nextUnit = $nextLesson ? $course->units->find($nextLesson->unit_id) : null;
@endphp

<x-layout :title="$course->title">
    <section class="bg-secondary-bg">
        <div class="page-container flex flex-col gap-4 pt-6 pb-12">
            <x-breadcrumb :links="['Trang chủ' => route('home')]" :current="$course->title" />

            <div class="flex flex-wrap items-center justify-between gap-x-16 gap-y-8">
                <div class="flex max-w-[620px] min-w-0 flex-[1_1_440px] flex-col gap-6">
                    <div class="flex flex-col gap-2">
                        <h1 class="text-[clamp(30px,6vw,48px)]/[1.25] font-bold">{{ $course->title }}</h1>
                        @if ($course->description)
                            <p class="htp-text-body-lg">{{ $course->description }}</p>
                        @endif
                    </div>

                    @if ($nextLesson)
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                            <x-button :href="route('courses.lessons.show', [$course, $nextLesson])">{{ $hasStarted ? 'Học tiếp' : 'Bắt đầu học' }}</x-button>
                            <p>Chương {{ $course->units->search($nextUnit) + 1 }}, bài {{ $lessons->search($nextLesson) + 1 }}: {{ $nextLesson->title }}</p>
                        </div>
                    @elseif ($lessons->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                            <x-button :href="route('courses.lessons.show', [$course, $lessons->first()])">Ôn lại từ đầu</x-button>
                            <p>Em đã học xong cả khóa học.</p>
                        </div>
                    @endif
                </div>

                <div class="shrink-0 max-[720px]:hidden">
                    @if ($course->thumbnail)
                        <img src="{{ Storage::disk('public')->url($course->thumbnail) }}" alt="" class="h-50 w-74 rounded-lg object-cover">
                    @else
                        <div class="[&>svg]:h-50 [&>svg]:w-auto [&>svg]:max-w-74">
                            <x-course-illustration :index="max(0, $course->position - 1)" />
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section id="chuong" class="page-container flex flex-col gap-6 pt-12 pb-16">
        <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
            <h2 class="htp-text-heading-2">Nội dung khóa học</h2>
            @if ($lessons->isNotEmpty())
                <p class="text-ink-muted">{{ $course->units->count() }} chương, {{ $lessons->count() }} bài</p>
            @endif
        </div>

        <div class="flex flex-wrap items-start gap-8">
            <div class="flex min-w-0 flex-[999_1_520px] flex-col gap-4">
                @if ($lessons->isEmpty())
                    <x-alert title="Bài học đang được chuẩn bị">Em quay lại sau nhé.</x-alert>
                @endif

                @foreach ($course->units as $unit)
                    @php
                        $unitDoneCount = $unit->lessons->filter(fn ($lesson) => $progress->get($lesson->id)?->isDone())->count();
                    @endphp
                    <div class="rounded-lg border-2 border-border bg-surface" x-data="{ isOpen: true }">
                        <h3>
                            <button
                                type="button"
                                class="group flex w-full cursor-pointer flex-wrap items-center gap-x-4 gap-y-2 rounded-md px-6 py-4 text-left focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-primary"
                                aria-expanded="true"
                                aria-controls="chuong-{{ $loop->iteration }}"
                                :aria-expanded="isOpen"
                                @click="isOpen = ! isOpen"
                            >
                                <span class="flex min-w-0 flex-[1_1_260px] flex-col">
                                    <span class="htp-text-caption text-ink-muted">Chương {{ $loop->iteration }}</span>
                                    <span class="htp-text-heading-3 group-hover:text-primary-text">{{ $unit->title }}</span>
                                </span>
                                @if ($unitDoneCount === $unit->lessons->count())
                                    <x-badge tone="success">Hoàn thành</x-badge>
                                @elseif ($hasStarted && $unit->is($nextUnit))
                                    <x-badge>Đang học</x-badge>
                                @endif
                                <span class="htp-text-label">{{ $unitDoneCount }}/{{ $unit->lessons->count() }} bài</span>
                                <x-line-icon name="chevron-down" class="ml-auto group-aria-expanded:rotate-180" />
                            </button>
                        </h3>

                        <div
                            id="chuong-{{ $loop->iteration }}"
                            class="flex flex-col gap-3 px-[clamp(12px,2.5vw,24px)] pt-1 pb-6"
                            x-show="isOpen"
                        >
                            @if ($unit->description)
                                <p class="text-ink-muted">{{ $unit->description }}</p>
                            @endif
                            <ol class="flex flex-col gap-3">
                                @foreach ($unit->lessons as $lesson)
                                    <li>
                                        <x-lesson-link
                                            :href="route('courses.lessons.show', [$course, $lesson])"
                                            :title="$lesson->title"
                                            :number="$lessons->search($lesson) + 1"
                                            :progress="$progress->get($lesson->id)"
                                            :current="$hasStarted && $lesson->is($nextLesson)"
                                            :question-count="$lesson->questions_count"
                                        />
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                @endforeach
            </div>

            <x-course-results class="max-[960px]:-order-1" :course="$course" :user="auth()->user()" :results="$results" />
        </div>
    </section>
</x-layout>
