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
    'total_questions', 'time_penalty', 'score',
])]
class PracticeAttempt extends Model
{
    /** @use HasFactory<PracticeAttemptFactory> */
    use HasFactory;

    /**
     * The standard time of a practice grows with its number of questions. It is generous: the students are in primary
     * school, and the time also covers reading the feedback between the questions.
     */
    private const SECONDS_PER_QUESTION = 30;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'correct_count' => 0,
        'time_penalty' => 0,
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
                'standard_seconds' => count($answers) * self::SECONDS_PER_QUESTION,
                'correct_count' => count(array_filter(array_column($answers, 'is_correct'))),
                'total_questions' => count($answers),
            ]);
            $attempt->time_penalty = $attempt->calculateTimePenalty();
            $attempt->score = $attempt->calculateScore();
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
     * The points taken off for being slow. Up to 120% of the standard time costs nothing, and speed earns nothing extra.
     */
    private function calculateTimePenalty(): float
    {
        $timePercent = $this->duration_seconds * 100 / $this->standard_seconds;

        return match (true) {
            $timePercent <= 120 => 0.0,
            $timePercent <= 150 => 0.5,
            $timePercent <= 200 => 1.0,
            default => 1.5,
        };
    }

    /**
     * The share of correct answers on a scale of 10, less the time penalty, with one decimal.
     */
    private function calculateScore(): float
    {
        $correctScore = round($this->correct_count * 10 / $this->total_questions, 1);

        return max(0, round($correctScore - $this->time_penalty, 1));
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
            'time_penalty' => 'float',
            'score' => 'float',
        ];
    }
}
