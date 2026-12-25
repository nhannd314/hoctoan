<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\PracticeAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * One completed run of a student through the practice questions of a lesson.
 */
#[Fillable([
    'user_id', 'lesson_id', 'started_at', 'completed_at', 'duration_seconds', 'standard_seconds', 'correct_count',
    'total_questions', 'time_bonus_percent', 'score',
])]
class PracticeAttempt extends Model
{
    /** @use HasFactory<PracticeAttemptFactory> */
    use HasFactory;

    /**
     * The share of correct answers, in percent, that is needed to earn extra points for speed.
     */
    private const MIN_CORRECT_PERCENT_FOR_BONUS = 70;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'correct_count' => 0,
        'time_bonus_percent' => 0,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return HasMany<PracticeAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(PracticeAnswer::class);
    }

    /**
     * Students can only open their own attempts, and only while the lesson is published.
     */
    public function isAvailableTo(User $user): bool
    {
        return $this->user_id === $user->id && $this->lesson->is_published && $this->lesson->unit->course->is_published;
    }

    /**
     * Save a completed practice with its answers, time and score, and update the student's progress.
     *
     * @param  non-empty-list<array{question_id: int, answer: string, is_correct: bool}>  $answers
     */
    public static function record(User $user, Lesson $lesson, CarbonInterface $startedAt, array $answers): self
    {
        return DB::transaction(function () use ($user, $lesson, $startedAt, $answers): self {
            $attempt = new self([
                'user_id' => $user->id,
                'lesson_id' => $lesson->id,
                'started_at' => $startedAt,
                'completed_at' => now(),
                'duration_seconds' => (int) $startedAt->diffInSeconds(now()),
                'standard_seconds' => $lesson->standard_seconds,
                'correct_count' => count(array_filter(array_column($answers, 'is_correct'))),
                'total_questions' => count($answers),
            ]);
            $attempt->time_bonus_percent = $attempt->calculateTimeBonusPercent();
            $attempt->score = round($attempt->correct_count * (100 + $attempt->time_bonus_percent) / 100, 2);
            $attempt->save();

            // An admin may have deleted a question after it was answered.
            $questionIds = $lesson->questions()->pluck('id');
            $attempt->answers()->createMany(array_map(fn (array $answer): array => [
                ...$answer,
                'question_id' => $questionIds->contains($answer['question_id']) ? $answer['question_id'] : null,
            ], $answers));

            LessonProgress::recordAttempt($attempt);

            return $attempt;
        });
    }

    /**
     * Compare the time taken with the standard time: within 10% of it the score stays as it is.
     */
    private function calculateTimeBonusPercent(): int
    {
        if (! $this->standard_seconds) {
            return 0;
        }

        $timePercent = $this->duration_seconds * 100 / $this->standard_seconds;
        $bonus = match (true) {
            $timePercent <= 70 => 10,
            $timePercent < 90 => 5,
            $timePercent <= 110 => 0,
            $timePercent <= 130 => -5,
            default => -10,
        };
        $hasEnoughCorrect = $this->correct_count * 100 >= $this->total_questions * self::MIN_CORRECT_PERCENT_FOR_BONUS;

        return $bonus > 0 && ! $hasEnoughCorrect ? 0 : $bonus;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'duration_seconds' => 'integer',
            'standard_seconds' => 'integer',
            'correct_count' => 'integer',
            'total_questions' => 'integer',
            'time_bonus_percent' => 'integer',
            'score' => 'float',
        ];
    }
}
