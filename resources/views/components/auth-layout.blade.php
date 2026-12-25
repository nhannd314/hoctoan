@props(['title', 'subtitle', 'illustration'])

<x-layout :title="$title" class="grid place-items-center bg-primary-bg px-[clamp(16px,4vw,40px)] py-12">
    <div class="flex w-full max-w-[980px] overflow-hidden rounded-lg bg-surface shadow-md">
        <div class="flex shrink-0 basis-[420px] items-center justify-center bg-primary px-8 py-12 max-[860px]:hidden">
            {{ $illustration }}
        </div>

        <div class="flex min-w-0 flex-1 flex-col gap-6 p-[clamp(24px,5vw,48px)]">
            <div class="flex flex-col gap-1">
                <h1 class="htp-text-heading-1">{{ $title }}</h1>
                <p class="text-ink-muted">{{ $subtitle }}</p>
            </div>

            {{ $slot }}
        </div>
    </div>
</x-layout>
