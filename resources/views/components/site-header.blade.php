@php
    $home = route('home');
@endphp

<header class="border-b-2 border-border bg-surface">
    <div class="page-container flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3 lg:gap-x-8">
        <a href="{{ $home }}" class="htp-text-heading-3 font-bold text-primary">Học Toán Pro</a>

        <nav aria-label="Menu chính" class="htp-text-label flex flex-auto flex-wrap gap-x-[clamp(14px,2.5vw,32px)] max-[720px]:order-3 max-[720px]:basis-full max-[720px]:justify-between max-[720px]:gap-x-2 max-[720px]:text-[16px] max-[360px]:gap-x-1 max-[360px]:text-[14px]">
            <x-nav-link :href="$home" :current="request()->routeIs('home')">Trang chủ</x-nav-link>
            <x-nav-link :href="$home.'#khoa-hoc'" :current="request()->routeIs('courses.*', 'practice.*')">Khóa học</x-nav-link>
            <x-nav-link :href="$home.'#thu-mot-cau'">Luyện tập</x-nav-link>
            <x-nav-link href="#chan-trang">Liên hệ</x-nav-link>
        </nav>

        @auth
            <x-user-menu :user="auth()->user()" />
        @else
            <x-button outline :href="route('login')">Đăng nhập</x-button>
        @endauth
    </div>
</header>
