@props(['course', 'href', 'index' => 0])

<a
    href="{{ $href }}"
    {{ $attributes->class('group flex h-full flex-col overflow-hidden rounded-lg border-2 border-border bg-surface hover:border-primary') }}
>
    @if ($course->thumbnail)
        <img src="{{ Storage::disk('public')->url($course->thumbnail) }}" alt="" loading="lazy" class="h-37 w-full object-cover">
    @else
        <div @class(['grid h-37 place-items-center', $index % 2 === 0 ? 'bg-secondary-bg' : 'bg-primary-bg'])>
            <x-course-illustration :index="$index" />
        </div>
    @endif

    <div class="flex flex-1 flex-col gap-2 p-6">
        <h3 class="htp-text-heading-3">{{ $course->title }}</h3>
        <p class="flex-1">{{ $course->description }}</p>
        <span class="htp-text-label text-primary-text group-hover:underline">Vào học {{ $course->title }}</span>
    </div>
</a>
