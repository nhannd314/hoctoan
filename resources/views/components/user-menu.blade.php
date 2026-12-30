@props(['user'])

@php
    $item = 'flex min-h-13 w-full cursor-pointer items-center gap-3 rounded-sm px-3 focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-primary';
    $links = [
        ['route' => 'progress.show', 'icon' => 'chart', 'label' => 'Tiến độ học'],
        ['route' => 'profile.edit', 'icon' => 'user', 'label' => 'Sửa hồ sơ'],
    ];
@endphp

<div
    {{ $attributes->class('relative') }}
    x-data="{ isOpen: false }"
    @click.outside="isOpen = false"
    @focusout="if ($event.relatedTarget && ! $root.contains($event.relatedTarget)) isOpen = false"
    @keydown.escape="if (isOpen) { isOpen = false; $refs.toggle.focus() }"
>
    <button
        type="button"
        x-ref="toggle"
        class="block cursor-pointer rounded-full focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-primary"
        aria-label="Tài khoản của {{ $user->name }}"
        aria-expanded="false"
        aria-controls="menu-tai-khoan"
        :aria-expanded="isOpen"
        @click="isOpen = ! isOpen"
    >
        <x-avatar :user="$user" class="size-13" />
    </button>

    <div
        id="menu-tai-khoan"
        class="absolute top-full right-0 z-10 mt-2 w-72 max-w-[calc(100vw-32px)] origin-top-right overflow-hidden rounded-lg border-2 border-border bg-surface shadow-md"
        x-show="isOpen"
        x-transition.origin.top.right
        x-cloak
    >
        <p class="flex min-w-0 flex-col border-b-2 border-border p-4">
            <span class="htp-text-label wrap-anywhere">{{ $user->name }}</span>
            <span class="htp-text-caption truncate text-ink-muted">{{ $user->email ?? $user->phone }}</span>
        </p>

        <ul class="p-2">
            @foreach ($links as $link)
                @php $isCurrent = request()->routeIs($link['route']); @endphp
                <li>
                    <a
                        href="{{ route($link['route']) }}"
                        @if ($isCurrent) aria-current="page" @endif
                        @class([$item, 'bg-primary-bg text-primary-text' => $isCurrent, 'hover:bg-surface-muted' => ! $isCurrent])
                    >
                        <x-line-icon :name="$link['icon']" class="shrink-0" />
                        {{ $link['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>

        <form method="post" action="{{ route('logout') }}" class="border-t-2 border-border p-2">
            @csrf
            <button type="submit" class="{{ $item }} text-danger-text hover:bg-danger-bg">
                <x-line-icon name="logout" class="shrink-0" />
                Đăng xuất
            </button>
        </form>
    </div>
</div>
