@props(['course', 'lesson', 'questions', 'token'])

@php
    $settings = [
        'questions' => $questions,
        'token' => $token,
        'answerUrl' => route('courses.lessons.practice.answers.store', [$course, $lesson]),
        'csrfToken' => csrf_token(),
    ];
@endphp

<form x-data="practice(@js($settings))" x-cloak @submit.prevent="submit" {{ $attributes->class('flex flex-col gap-6') }}>
    <div class="flex flex-col gap-2">
        <div class="htp-text-heading-3 flex items-center justify-between gap-4">
            <p>Câu <span x-text="answeredCount + (feedback ? 0 : 1)"></span>/<span x-text="total"></span></p>
            <div role="timer" aria-label="Thời gian làm bài" class="flex items-center gap-2 tabular-nums">
                <x-line-icon name="clock" class="text-primary" />
                <span><span class="inline-block min-w-[1.35em] text-center" x-text="minutesText"></span>:<span class="inline-block w-[1.35em] text-center" x-text="secondsText"></span></span>
            </div>
        </div>
        <div class="htp-progress htp-is-primary">
            <div class="htp-progress__track" role="progressbar" aria-label="Số câu đã làm" aria-valuemin="0" :aria-valuemax="total" :aria-valuenow="answeredCount">
                <div class="htp-progress__bar" :style="{ width: `${answeredCount / total * 100}%` }"></div>
            </div>
        </div>
        <p class="htp-text-caption text-ink-muted">Đúng <span x-text="correctCount"></span> câu</p>
    </div>

    <div class="grid min-h-30 place-items-center text-center">
        <template x-ref="blank">
            <span
                class="htp-field mx-2 align-middle"
                :class="{ 'is-correct': feedback?.isCorrect, 'is-wrong': feedback && ! feedback.isCorrect }"
            ><input
                type="text"
                x-model="answer"
                class="max-w-full"
                :class="question.isNumeric ? 'w-28' : 'w-56'"
                :inputmode="question.isNumeric ? 'numeric' : 'text'"
                :readonly="feedback !== null"
                :aria-invalid="Boolean(feedback && ! feedback.isCorrect)"
                aria-label="Đáp án của em"
                autocomplete="off"
                autocapitalize="none"
                spellcheck="false"
                maxlength="255"
            ></span>
        </template>
        {{-- Sanitized by Question::renderedContent(). --}}
        <div
            x-ref="question"
            role="heading"
            aria-level="2"
            tabindex="-1"
            class="question-content w-full max-w-150 text-balance outline-none"
            :class="question.isMath ? 'htp-text-math-lg' : 'htp-text-heading-2'"
            x-html="questionHtml"
        ></div>
    </div>

    <template x-if="question.type === 'choice'">
        <div role="radiogroup" aria-label="Chọn một đáp án" class="grid grid-cols-2 gap-3" :class="{ 'max-[600px]:grid-cols-1': question.options.some((option) => option.length > 10) }">
            <template x-for="(option, optionIndex) in question.options" :key="`${question.id}-${optionIndex}`">
                <label
                    class="htp-answer min-h-20 text-[24px] max-[420px]:gap-2 max-[420px]:p-3 max-[420px]:text-[20px]"
                    :class="{ 'is-correct': isRight(option), 'is-wrong': isWrong(option) }"
                >
                    <input type="radio" name="dap-an" :value="option" x-model="answer" :disabled="feedback !== null || isSending">
                    <span class="htp-answer__key" x-text="'ABCDEF'[optionIndex]"></span>
                    <template x-if="question.optionImages[optionIndex]">
                        <img :src="question.optionImages[optionIndex]" alt="" class="h-24 min-w-0 flex-1 object-contain">
                    </template>
                    {{-- A picture-only option is named after its letter, which is already shown, so the name is only read out. --}}
                    <span
                        class="min-w-0 wrap-anywhere"
                        :class="{ 'sr-only': question.optionImages[optionIndex] && option === `Hình ${'ABCDEF'[optionIndex]}` }"
                        x-text="option"
                    ></span>
                    <x-line-icon name="check" x-show="isRight(option)" />
                    <x-line-icon name="x" x-show="isWrong(option)" />
                </label>
            </template>
        </div>
    </template>

    <div role="status" class="empty:hidden">
        <x-alert :role="false" tone="success" title="Đúng rồi!" x-show="feedback?.isCorrect">
            <span x-text="feedback?.explanation"></span>
        </x-alert>
        <x-alert :role="false" tone="danger" x-show="feedback && ! feedback.isCorrect">
            <x-slot:title>Chưa đúng, đáp án là <span x-text="feedback?.correctAnswer"></span></x-slot:title>
            <span x-text="feedback?.explanation"></span>
        </x-alert>
        <x-alert :role="false" tone="warning" title="Chưa gửi được câu trả lời" x-show="hasFailed">Em kiểm tra mạng rồi bấm lại nhé.</x-alert>
    </div>

    <x-button
        type="submit"
        class="w-full max-w-80 self-center"
        x-bind:disabled="isSending || answer.trim() === ''"
        x-bind:class="{ 'invisible': isButtonHidden }"
        x-text="buttonText"
    >Kiểm tra</x-button>
</form>
