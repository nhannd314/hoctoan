<?php

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\PracticeAnswer;
use App\Models\PracticeAttempt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
    $this->user = User::factory()->create();
    $this->lesson = Lesson::factory()->create(['standard_seconds' => 100]);
});

/**
 * Complete the practice of the lesson with the given number of correct answers in the given time.
 */
function practise(Lesson $lesson, User $user, int $correct, int $seconds): PracticeAttempt
{
    $answers = $lesson->questions->values()->map(fn (Question $question, int $index): array => [
        'question_id' => $question->id,
        'answer' => $index < $correct ? '24' : '21',
        'is_correct' => $index < $correct,
    ]);

    return PracticeAttempt::record($user, $lesson, now()->subSeconds($seconds), $answers->all());
}

test('questions are kept in order within their lesson', function () {
    Question::factory()->create();
    $second = Question::factory()->for($this->lesson)->create(['position' => 2]);
    $first = Question::factory()->for($this->lesson)->create(['position' => 1]);
    $appended = Question::factory()->for($this->lesson)->create();

    expect($this->lesson->questions->modelKeys())->toBe([$first->id, $second->id, $appended->id]);
});

test('choice questions accept only the correct option', function () {
    $question = Question::factory()->create();

    expect($question->isCorrect('24'))->toBeTrue()
        ->and($question->isCorrect('21'))->toBeFalse()
        ->and($question->isCorrect(''))->toBeFalse()
        ->and($question->correctAnswers())->toBe(['24']);
});

test('fill questions accept every listed spelling and ignore case, spaces and accent encoding', function (string $answer, bool $isCorrect) {
    $question = Question::factory()->fill('24', 'hai mươi tư')->create();

    expect($question->isCorrect($answer))->toBe($isCorrect);
})->with([
    ['24', true],
    [' Hai  mươi TƯ ', true],
    [Normalizer::normalize('hai mươi tư', Normalizer::FORM_D), true],
    ['hai muoi tu', false],
    ['', false],
]);

test('the score is the number of correct answers adjusted for time', function (int $seconds, int $bonus, float $score) {
    Question::factory()->count(10)->for($this->lesson)->create();

    $attempt = practise($this->lesson, $this->user, correct: 8, seconds: $seconds)->refresh();

    expect($attempt->duration_seconds)->toBe($seconds)
        ->and($attempt->time_bonus_percent)->toBe($bonus)
        ->and($attempt->score)->toBe($score);
})->with([
    'up to 70%' => [70, 10, 8.8],
    'just over 70%' => [71, 5, 8.4],
    'just under 90%' => [89, 5, 8.4],
    'from 90%' => [90, 0, 8.0],
    'up to 110%' => [110, 0, 8.0],
    'just over 110%' => [111, -5, 7.6],
    'up to 130%' => [130, -5, 7.6],
    'over 130%' => [131, -10, 7.2],
]);

test('extra points for speed need at least 70% correct', function (int $correct, float $score) {
    Question::factory()->count(10)->for($this->lesson)->create();

    expect(practise($this->lesson, $this->user, $correct, seconds: 10)->score)->toBe($score);
})->with([[7, 7.7], [6, 6.0]]);

test('without a standard time the score is not adjusted', function () {
    $this->lesson->update(['standard_seconds' => null]);
    Question::factory()->count(2)->for($this->lesson)->create();

    expect(practise($this->lesson, $this->user, correct: 2, seconds: 5000)->score)->toBe(2.0);
});

test('a completed practice marks the lesson as done, even with wrong answers', function () {
    Question::factory()->count(2)->for($this->lesson)->create();

    $attempt = practise($this->lesson, $this->user, correct: 1, seconds: 100);

    expect(LessonProgress::sole())->percent->toBe(50)->score->toBe(1.0)->isDone()->toBeTrue()
        ->and($attempt->answers()->pluck('is_correct')->all())->toBe([true, false]);
});

test('doing the practice again keeps the best progress and the best score', function () {
    Question::factory()->count(10)->for($this->lesson)->create();

    practise($this->lesson, $this->user, correct: 10, seconds: 200);
    expect(LessonProgress::sole())->percent->toBe(100)->score->toBe(9.0)->duration_seconds->toBe(200);

    practise($this->lesson, $this->user, correct: 9, seconds: 50);
    expect(LessonProgress::sole())->percent->toBe(100)->score->toBe(9.9)->duration_seconds->toBe(50);

    practise($this->lesson, $this->user, correct: 1, seconds: 100);
    expect(LessonProgress::sole())->percent->toBe(100)->score->toBe(9.9)->duration_seconds->toBe(50)
        ->and($this->user->practiceAttempts()->count())->toBe(3);
});

test('deleting a question keeps the answers and scores already given', function () {
    [$first] = Question::factory()->count(2)->for($this->lesson)->create();
    $attempt = practise($this->lesson, $this->user, correct: 2, seconds: 50);

    $first->delete();

    expect($attempt->refresh())->score->toBe(2.2)->total_questions->toBe(2)
        ->and($attempt->answers()->count())->toBe(2);
});

test('deleting a student deletes their practice results', function () {
    PracticeAnswer::factory()->for(PracticeAttempt::factory()->for($this->user)->for($this->lesson), 'attempt')->create();
    LessonProgress::factory()->for($this->user)->create();

    $this->user->delete();

    $this->assertDatabaseEmpty('practice_attempts');
    $this->assertDatabaseEmpty('practice_answers');
    $this->assertDatabaseEmpty('lesson_progress');
});
