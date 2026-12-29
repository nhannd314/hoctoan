<footer id="chan-trang" class="border-t-2 border-border bg-surface">
    <div class="page-container flex flex-wrap items-center justify-between gap-x-8 gap-y-2 py-6">
        <p class="htp-text-caption text-ink-muted">© {{ now()->year }} Học Toán Pro</p>

        <nav aria-label="Chân trang" class="htp-text-caption flex flex-wrap gap-x-6">
            <x-nav-link :href="route('home').'#khoa-hoc'">Khóa học</x-nav-link>
            <x-nav-link href="#chan-trang">Chính sách bảo mật</x-nav-link>
            <x-nav-link href="mailto:nhannd314@gmail.com">nhannd314@gmail.com</x-nav-link>
        </nav>
    </div>
</footer>
