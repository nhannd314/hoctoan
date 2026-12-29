@props(['lesson'])

<a
    href="{{ route('courses.lessons.show', [$lesson->unit->course, $lesson]) }}"
    {{ $attributes->class('group flex h-full flex-col gap-1 rounded-md border-2 border-border bg-surface p-4 transition-colors hover:border-primary') }}
>
    <span class="htp-text-caption text-primary-text">{{ $lesson->unit->course->title }}</span>
    <h3 class="htp-text-label wrap-anywhere group-hover:text-primary-text">{{ $lesson->title }}</h3>
    <span class="htp-text-caption text-ink-muted">{{ $lesson->unit->title }}</span>
</a>
