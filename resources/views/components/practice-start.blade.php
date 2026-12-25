@props(['course', 'lesson'])

<div {{ $attributes->class('flex flex-col items-center gap-4 text-center') }}>
    <p class="htp-text-heading-3">Em đã sẵn sàng chưa?</p>
    <x-button :href="route('courses.lessons.practice.create', [$course, $lesson])" class="w-full max-w-80">Bắt đầu ôn tập</x-button>
</div>
