{{-- $students comes from the view composer in AppServiceProvider. --}}
@props(['user'])

@php
    $titles = [1 => 'Nhà toán học', 2 => 'Giáo sư', 3 => 'Tiến sĩ', 4 => 'Thạc sĩ', 5 => 'Cử nhân'];
    $sharedTitle = 'Học sinh xuất sắc';
@endphp

<div
    {{ $attributes->class('fixed top-1/5 right-4 z-20') }}
    x-data="{ isOpen: false }"
    @click.outside="isOpen = false"
    @focusout="if ($event.relatedTarget && ! $root.contains($event.relatedTarget)) isOpen = false"
    @keydown.escape="if (isOpen) { isOpen = false; $refs.toggle.focus() }"
>
    <button
        type="button"
        x-ref="toggle"
        class="grid size-13 cursor-pointer place-items-center rounded-full border-2 border-warning-border bg-warning-bg text-warning-text shadow-md focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-primary"
        aria-label="Bảng xếp hạng toàn trường"
        aria-expanded="false"
        aria-controls="bang-xep-hang"
        :aria-expanded="isOpen"
        @click="isOpen = ! isOpen"
    >
        <x-line-icon name="trophy" />
    </button>

    <div
        id="bang-xep-hang"
        class="fixed inset-y-0 right-0 flex w-96 max-w-full flex-col border-l-2 border-border bg-surface shadow-md"
        x-show="isOpen"
        x-transition
        x-cloak
    >
        <div class="flex items-center justify-between gap-3 border-b-2 border-border py-2 pr-2 pl-5">
            <h2 class="htp-text-heading-3">Top 10 toàn trường</h2>
            <button
                type="button"
                class="grid size-13 shrink-0 cursor-pointer place-items-center rounded-full hover:bg-surface-muted focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-primary"
                aria-label="Đóng bảng xếp hạng"
                @click="isOpen = false; $refs.toggle.focus()"
            >
                <x-line-icon name="x" />
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto p-2">
            @if ($students->isEmpty())
                <p class="p-3 text-ink-muted">Bảng xếp hạng đang chờ bạn đầu tiên.</p>
            @else
                <ol>
                    @foreach ($students as $student)
                        @php
                            // Students with the same points share a place, and with it the title.
                            $rank = $students->where('points', '>', $student->points)->count() + 1;
                            $isMe = $student->user_id === $user?->id;
                        @endphp
                        <li @class(['flex items-center gap-3 rounded-sm px-3 py-2', 'bg-primary-bg' => $isMe])>
                            <span class="htp-text-label min-w-6 shrink-0">{{ $rank }}</span>
                            <x-avatar :user="$student->user" class="size-11" />
                            <span class="min-w-0 flex-1 wrap-anywhere">
                                <span @class(['block', 'font-semibold' => $isMe])>{{ $student->user->name }}{{ $isMe ? ' (em)' : '' }}</span>
                                <span @class(['htp-text-caption block', 'text-warning-text' => $rank <= 5, 'text-ink-muted' => $rank > 5])>{{ $titles[$rank] ?? $sharedTitle }}</span>
                            </span>
                            <span class="htp-text-label shrink-0"><x-points :value="$student->points" /></span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>
</div>
