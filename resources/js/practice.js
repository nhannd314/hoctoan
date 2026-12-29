import { playSound, unlockSounds } from './sounds';

/**
 * How long the feedback stays before the next question, in milliseconds: longer after a mistake and for a long
 * explanation, so that the student has time to read it.
 */
const feedbackDuration = ({ isCorrect, explanation }) =>
    Math.min((isCorrect ? 800 : 1500) + (explanation?.length ?? 0) * (isCorrect ? 15 : 25), 4000);

/**
 * Plays the practice of a lesson. The server grades every answer and only then sends the solution. The result is saved
 * with the last answer, so leaving or reloading the page before that starts over.
 */
export default ({ questions, token, answerUrl, csrfToken }) => ({
    questions,
    answeredCount: 0,
    correctCount: 0,
    seconds: 0,
    total: questions.length,
    // Not called "index": Alpine sets a variable with that name inside x-for keys.
    currentIndex: 0,
    answer: '',
    feedback: null,
    isSending: false,
    hasFailed: false,
    timer: null,
    nextTimer: null,
    confirmLeaving: null,

    init() {
        const startedAt = Date.now();

        this.timer = setInterval(() => {
            this.seconds = Math.floor((Date.now() - startedAt) / 1000);
        }, 1000);

        // The browser shows its own dialog and text when the student closes, reloads or leaves the page.
        this.confirmLeaving = (event) => {
            if (this.answeredCount > 0 && ! this.feedback?.resultUrl) {
                event.preventDefault();
            }
        };
        window.addEventListener('beforeunload', this.confirmLeaving);
    },

    destroy() {
        clearInterval(this.timer);
        clearTimeout(this.nextTimer);
        window.removeEventListener('beforeunload', this.confirmLeaving);
    },

    get question() {
        return this.questions[this.currentIndex];
    },

    get questionHtml() {
        return this.question.content.replace('<span data-blank></span>', () => this.$refs.blank.innerHTML.trim());
    },

    get minutesText() {
        return String(Math.floor(this.seconds / 60)).padStart(2, '0');
    },

    get secondsText() {
        return String(this.seconds % 60).padStart(2, '0');
    },

    get buttonText() {
        return this.feedback?.resultUrl ? 'Xem kết quả' : 'Kiểm tra';
    },

    /**
     * The next question comes by itself, so there is no button for it.
     */
    get isButtonHidden() {
        return this.feedback !== null && ! this.feedback.resultUrl;
    },

    isRight(option) {
        return this.feedback !== null && option === this.feedback.correctAnswer;
    },

    isWrong(option) {
        return this.feedback !== null && option === this.answer && ! this.isRight(option);
    },

    submit() {
        if (this.isSending) {
            return;
        }

        if (! this.feedback) {
            return this.check();
        }

        this.next();
    },

    /**
     * Runs by itself after the feedback, or earlier when the student presses Enter or the result button.
     */
    next() {
        clearTimeout(this.nextTimer);

        if (this.feedback.resultUrl) {
            this.isSending = true;
            window.location.replace(this.feedback.resultUrl);

            return;
        }

        this.currentIndex++;
        this.answer = '';
        this.feedback = null;
        this.$nextTick(() => (this.$refs.question.querySelector('input') ?? this.$refs.question).focus());
    },

    async check() {
        if (this.answer.trim() === '') {
            return;
        }

        unlockSounds();
        this.isSending = true;
        this.hasFailed = false;

        try {
            const response = await fetch(answerUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ token, question_id: this.question.id, answer: this.answer }),
            });

            // Logged out, removed, started again in another tab, or an expired page: start over.
            if ([401, 404, 409, 419].includes(response.status)) {
                window.removeEventListener('beforeunload', this.confirmLeaving);
                window.location.reload();

                return;
            }

            if (! response.ok) {
                throw new Error(`Unexpected status ${response.status}`);
            }

            this.feedback = await response.json();
            this.answer = this.feedback.answer;
            this.correctCount = this.feedback.correctCount;
            this.answeredCount++;
            playSound(this.feedback.isCorrect ? 'correct' : 'wrong');

            if (this.feedback.resultUrl) {
                clearInterval(this.timer);
            }

            this.nextTimer = setTimeout(() => this.next(), feedbackDuration(this.feedback));
        } catch {
            this.hasFailed = true;
        }

        this.isSending = false;
    },
});
