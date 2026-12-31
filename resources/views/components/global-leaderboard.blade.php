{{-- $students comes from the view composer in AppServiceProvider. --}}
@props(['user'])

@php
    $titles = [1 => 'Nhà toán học', 2 => 'Giáo sư', 3 => 'Tiến sĩ', 4 => 'Thạc sĩ', 5 => 'Cử nhân'];
    $sharedTitle = 'Học sinh xuất sắc';
@endphp

<div
    {{ $attributes }}
    x-data="{ isOpen: false }"
    @click.outside="isOpen = false"
    @focusout="if ($event.relatedTarget && ! $root.contains($event.relatedTarget)) isOpen = false"
    @keydown.escape="if (isOpen) { isOpen = false; $refs.toggle.focus() }"
>
    <button
        type="button"
        x-ref="toggle"
        class="grid size-13 cursor-pointer place-items-center rounded-full border-2 border-warning-border bg-warning-bg text-warning-text focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-primary"
        aria-label="Bảng xếp hạng toàn trường"
        aria-expanded="false"
        aria-controls="bang-xep-hang"
        :aria-expanded="isOpen"
        @click="isOpen = ! isOpen"
    >
        <x-line-icon name="trophy" />
    </button>

    {{-- Placed against the parent of this component, so that it stays on the screen on phones. --}}
    <div
        id="bang-xep-hang"
        class="absolute top-full right-0 z-10 mt-2 max-h-[calc(100vh-120px)] w-96 max-w-[calc(100vw-32px)] origin-top-right overflow-y-auto rounded-lg border-2 border-border bg-surface p-2 shadow-md"
        x-show="isOpen"
        x-transition.origin.top.right
        x-cloak
    >
        <h2 class="htp-text-heading-3 p-3">Top 10 toàn trường</h2>

        @if ($students->isEmpty())
            <p class="px-3 pb-3 text-ink-muted">Bảng xếp hạng đang chờ bạn đầu tiên.</p>
        @else
            <ol>
                @foreach ($students as $student)
                    @php
                        // Students with the same points share a place, and with it the title.
                        $rank = $students->where('points', '>', $student->points)->count() + 1;
                        $isMe = $student->user_id === $user->id;
                    @endphp
                    <li @class(['flex items-center gap-3 rounded-sm px-3 py-2', 'bg-primary-bg' => $isMe])>
                        <span class="htp-text-label min-w-6 shrink-0">{{ $rank }}</span>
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
