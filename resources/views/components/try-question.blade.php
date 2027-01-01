@props(['question'])

<div
    x-data="{
        picked: null,
        get solved() { return this.picked === @js($question['answer']) },
        get missed() { return this.picked !== null && ! this.solved },
    }"
    {{ $attributes->class('flex flex-col gap-4 rounded-lg bg-surface p-[clamp(16px,3vw,24px)] shadow-md') }}
>
    <h2 class="htp-text-heading-3">Thử một câu: {{ $question['question'] }}</h2>

    @isset($question['story'])
        <p class="htp-text-body-lg">{{ $question['story'] }}</p>
    @endisset

    @isset($question['tiles'])
        <ul class="flex flex-wrap justify-center gap-2 py-4">
            @foreach ($question['tiles'] as $tile)
                <li @class([
                    'htp-text-heading-3 flex h-12 min-w-12 items-center justify-center rounded-md px-3',
                    'bg-primary text-surface' => $tile === '?',
                    'bg-primary-bg' => $tile !== '?',
                ])>{{ $tile }}</li>
            @endforeach
        </ul>
    @endisset

    @if (($question['picture'] ?? null) === 'blocks')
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
    @endif

    <fieldset class="grid min-w-0 grid-cols-2 gap-3 max-[600px]:grid-cols-1">
        <legend class="sr-only">{{ $question['question'] }}</legend>
        @foreach (array_combine(['A', 'B', 'C', 'D'], $question['options']) as $letter => $value)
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
        <x-alert :role="false" title="Gợi ý" x-show="picked === null">{{ $question['hint'] }}</x-alert>
        <x-alert :role="false" tone="success" title="Đúng rồi!" x-cloak x-show="solved">{{ $question['explanation'] }}</x-alert>
        <x-alert :role="false" tone="danger" title="Chưa đúng, em thử lại nhé" x-cloak x-show="missed">{{ $question['retry'] }}</x-alert>
    </div>
</div>
