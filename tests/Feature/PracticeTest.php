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
    $this->lesson = Lesson::factory()->create();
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

test('the score is out of 10 and loses points only when the practice takes too long', function (int $seconds, float $penalty, float $score) {
    Question::factory()->count(10)->for($this->lesson)->create();

    $attempt = practise($this->lesson, $this->user, correct: 8, seconds: $seconds)->refresh();

    expect($attempt)->duration_seconds->toBe($seconds)
        ->standard_seconds->toBe(300)
        ->time_penalty->toBe($penalty)
        ->score->toBe($score);
})->with([
    'very fast earns nothing extra' => [10, 0.0, 8.0],
    'up to 120%' => [360, 0.0, 8.0],
    'just over 120%' => [361, 0.5, 7.5],
    'up to 150%' => [450, 0.5, 7.5],
    'just over 150%' => [451, 1.0, 7.0],
    'up to 200%' => [600, 1.0, 7.0],
    'over 200%' => [601, 1.5, 6.5],
]);

test('the score is rounded to one decimal and never below zero', function (int $correct, int $seconds, float $score) {
    Question::factory()->count(3)->for($this->lesson)->create();

    expect(practise($this->lesson, $this->user, $correct, $seconds)->score)->toBe($score);
})->with([
    'rounded' => [2, 30, 6.7],
    'not below zero' => [0, 5000, 0.0],
]);

test('a completed practice marks the lesson as done, even with wrong answers', function () {
    Question::factory()->count(2)->for($this->lesson)->create();

    $attempt = practise($this->lesson, $this->user, correct: 1, seconds: 50);

    expect(LessonProgress::sole())->percent->toBe(50)->score->toBe(5.0)->isDone()->toBeTrue()
        ->and($attempt->answers()->pluck('is_correct')->all())->toBe([true, false]);
});

test('doing the practice again keeps the best progress and the best score', function () {
    Question::factory()->count(10)->for($this->lesson)->create();

    practise($this->lesson, $this->user, correct: 10, seconds: 400);
    expect(LessonProgress::sole())->percent->toBe(100)->score->toBe(9.5)->duration_seconds->toBe(400);

    practise($this->lesson, $this->user, correct: 10, seconds: 50);
    expect(LessonProgress::sole())->percent->toBe(100)->score->toBe(10.0)->duration_seconds->toBe(50);

    practise($this->lesson, $this->user, correct: 1, seconds: 100);
    expect(LessonProgress::sole())->percent->toBe(100)->score->toBe(10.0)->duration_seconds->toBe(50)
        ->and($this->user->practiceAttempts()->count())->toBe(3);
});

test('deleting a question keeps the answers and scores already given', function () {
    [$first] = Question::factory()->count(2)->for($this->lesson)->create();
    $attempt = practise($this->lesson, $this->user, correct: 2, seconds: 50);

    $first->delete();

    expect($attempt->refresh())->score->toBe(10.0)->total_questions->toBe(2)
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
