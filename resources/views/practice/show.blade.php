<x-layout :title="'Ôn tập: '.$lesson->title">
    <section class="bg-secondary-bg">
        <div class="page-container flex flex-col gap-3 pt-6 pb-8 max-[600px]:gap-1 max-[600px]:pt-3 max-[600px]:pb-4">
            <x-breadcrumb
                class="max-[600px]:hidden"
                :links="[
                    'Trang chủ' => route('home'),
                    $course->title => route('courses.show', $course),
                    'Bài '.$number => route('courses.lessons.show', [$course, $lesson]),
                ]"
                current="Ôn tập"
            />
            <p class="htp-text-label text-secondary-text">Ôn tập chương {{ $unitNumber }}, bài {{ $number }}</p>
            <h1 class="htp-text-heading-1">{{ $lesson->title }}</h1>
        </div>
    </section>

    <div class="page-container flex flex-wrap items-start gap-8 pt-8 pb-16 max-[600px]:pt-4">
        <div class="min-w-0 flex-[999_1_520px] rounded-lg border-2 border-border bg-surface p-[clamp(16px,3.5vw,40px)]">
            @if ($attempt)
                <x-practice-result :attempt="$attempt" :course="$course" :lesson="$lesson" />
            @else
                <x-practice-player :course="$course" :lesson="$lesson" :questions="$questions" :token="$token" />
            @endif
        </div>

        <x-course-results :course="$course" :lesson="$lesson" :user="auth()->user()" :results="$results" />
    </div>
</x-layout>
