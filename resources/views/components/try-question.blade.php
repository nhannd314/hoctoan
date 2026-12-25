@php
    $answers = ['A' => '108', 'B' => '153', 'C' => '135', 'D' => '315'];
@endphp

<div
    x-data="{
        picked: null,
        get solved() { return this.picked === '135' },
        get missed() { return this.picked !== null && ! this.solved },
    }"
    {{ $attributes->class('flex flex-col gap-4 rounded-lg bg-surface p-[clamp(16px,3vw,24px)] shadow-md') }}
>
    <h2 class="htp-text-heading-3">Thử một câu: có bao nhiêu ô vuông?</h2>

    <svg viewBox="0 0 252 140" role="img" aria-label="Một bảng 100 ô, ba thanh 10 ô và năm ô lẻ" class="w-full max-w-81 self-center">
        <rect class="fill-primary" width="140" height="140" rx="3" />
        @foreach ([160, 182, 204] as $x)
            <rect class="fill-secondary" x="{{ $x }}" width="14" height="140" rx="3" />
        @endforeach
        @foreach ([46, 66, 86, 106, 126] as $y)
            <rect class="fill-warning" x="238" y="{{ $y }}" width="14" height="14" rx="3" />
        @endforeach
        <g class="stroke-surface" stroke-width="1.2">
            @foreach (range(14, 126, 14) as $offset)
                <path d="M{{ $offset }} 0v140M0 {{ $offset }}h140M160 {{ $offset }}h58" />
            @endforeach
        </g>
    </svg>

    <fieldset class="grid min-w-0 grid-cols-2 gap-3">
        <legend class="sr-only">Chọn số ô vuông</legend>
        @foreach ($answers as $letter => $value)
            <label
                class="htp-answer"
                :class="{ 'is-correct': solved && picked === '{{ $value }}', 'is-wrong': missed && picked === '{{ $value }}' }"
            >
                <input type="radio" name="thu-mot-cau" value="{{ $value }}" x-model="picked" :disabled="solved">
                <span class="htp-answer__key">{{ $letter }}</span>
                <span>{{ $value }}</span>
                <x-line-icon name="check" x-cloak x-show="solved && picked === '{{ $value }}'" />
                <x-line-icon name="x" x-cloak x-show="missed && picked === '{{ $value }}'" />
            </label>
        @endforeach
    </fieldset>

    <div role="status" class="min-h-23">
        <x-alert :role="false" title="Gợi ý" x-show="picked === null">Bảng tím có 100 ô, mỗi thanh cam có 10 ô.</x-alert>
        <x-alert :role="false" tone="success" title="Đúng rồi!" x-cloak x-show="solved">100 + 30 + 5 = 135</x-alert>
        <x-alert :role="false" tone="danger" title="Chưa đúng, em thử lại nhé" x-cloak x-show="missed">Đếm số trăm, số chục, rồi số đơn vị.</x-alert>
    </div>
</div>
