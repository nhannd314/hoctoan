<x-layout>
    <section class="bg-primary-bg">
        <div class="page-container flex flex-wrap items-center gap-12 py-[clamp(32px,6vw,64px)]">
            <div class="flex min-w-0 flex-[1_1_380px] flex-col gap-6">
                <h1 class="htp-text-display text-[clamp(30px,6vw,48px)] leading-[1.25] text-balance">Toán dễ hiểu,<br>từ lớp 1 đến lớp 5</h1>
                <p class="htp-text-body-lg max-w-115">Em xem hình, thử làm và biết ngay mình đúng hay chưa. Chưa đúng thì có gợi ý để làm lại.</p>
                <div class="flex flex-wrap gap-3">
                    <x-button href="#thu-mot-cau">Bắt đầu học</x-button>
                    <x-button outline href="#khoa-hoc">Xem khóa học</x-button>
                </div>
            </div>

            <x-try-question :question="$tryQuestion" id="thu-mot-cau" class="min-w-0 flex-[1_1_440px]" />
        </div>
    </section>

    <section id="khoa-hoc" class="page-container flex flex-col gap-8 py-16">
        <div class="flex flex-col gap-2">
            <h2 class="htp-text-heading-1">Khóa học</h2>
            <p class="text-ink-muted">Chọn lớp của em để bắt đầu.</p>
        </div>

        @if ($courses->isEmpty())
            <x-alert title="Khóa học đang được chuẩn bị">Em quay lại sau nhé.</x-alert>
        @else
            <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,300px),1fr))] gap-6">
                @foreach ($courses as $course)
                    <li>
                        <x-course-card :course="$course" :index="$loop->index" :href="route('courses.show', $course)" />
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($newLessons->isNotEmpty())
        <section id="bai-hoc-moi" class="page-container flex flex-col gap-8 pb-16">
            <div class="flex flex-col gap-2">
                <h2 class="htp-text-heading-1">Bài học mới</h2>
                <p class="text-ink-muted">Những bài vừa được thêm vào các khóa học.</p>
            </div>

            <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,300px),1fr))] gap-4">
                @foreach ($newLessons as $lesson)
                    <li>
                        <x-new-lesson-card :lesson="$lesson" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layout>
