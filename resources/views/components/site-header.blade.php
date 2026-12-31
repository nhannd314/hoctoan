@php
    $home = route('home');
@endphp

<header class="border-b-2 border-border bg-surface">
    <div class="page-container flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3 lg:gap-x-8">
        <a href="{{ $home }}" class="htp-text-heading-3 font-bold text-primary max-[400px]:text-[20px]">Học Toán Pro</a>

        <nav aria-label="Menu chính" class="htp-text-label flex flex-auto flex-wrap gap-1 max-[900px]:order-3 max-[900px]:basis-full max-[540px]:justify-between max-[540px]:gap-x-0 max-[540px]:text-[16px] max-[400px]:text-[14px] max-[340px]:text-[13px]">
            <x-nav-link pill :href="$home" :current="request()->routeIs('home')">Trang chủ</x-nav-link>
            <x-nav-link pill :href="$home.'#khoa-hoc'" :current="request()->routeIs('courses.*', 'practice.*')">Khóa học</x-nav-link>
            <x-nav-link pill :href="$home.'#thu-mot-cau'">Luyện tập</x-nav-link>
            <x-nav-link pill href="#chan-trang">Liên hệ</x-nav-link>
        </nav>

        @auth
            <div class="relative flex items-center gap-3 max-[400px]:gap-2">
                <x-global-leaderboard :user="auth()->user()" />
                <x-user-menu :user="auth()->user()" />
            </div>
        @else
            <x-button outline class="max-[400px]:px-3 max-[400px]:text-[16px]" :href="route('login')">Đăng nhập</x-button>
        @endauth
    </div>
</header>
