<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\LessonProgressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's best results in one lesson over all practice attempts. The number of correct answers and the score each
 * keep their own best value, so doing the practice again never lowers either of them.
 *
 * @property-read int $percent
 */
#[Fillable(['user_id', 'lesson_id', 'correct_count', 'total_questions', 'score', 'duration_seconds', 'completed_at'])]
class LessonProgress extends Model
{
    /** @use HasFactory<LessonProgressFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'lesson_progress';

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'correct_count' => 0,
        'total_questions' => 0,
    ];

    /**
     * Take over the results of an attempt where they are better. Must run inside a transaction.
     */
    public static function recordAttempt(PracticeAttempt $attempt): self
    {
        $key = $attempt->only(['user_id', 'lesson_id']);
        static::query()->createOrFirst($key);
        $progress = static::query()->where($key)->lockForUpdate()->sole();

        if ($attempt->correct_count * max(1, $progress->total_questions) >= $progress->correct_count * $attempt->total_questions) {
            $progress->correct_count = $attempt->correct_count;
            $progress->total_questions = $attempt->total_questions;
        }

        if ($progress->score === null || $attempt->score > $progress->score) {
            $progress->score = $attempt->score;
            $progress->duration_seconds = $attempt->duration_seconds;
        }

        $progress->completed_at ??= $attempt->completed_at;

        $progress->save();

        return $progress;
    }

    /**
     * Get the students with the most points in the given lessons.
     *
     * @param  Builder<Lesson>  $lessonIds  A query that selects the ids of the lessons.
     * @return Collection<int, LessonProgress> Rows with a user_id, the summed points and the user.
     */
    public static function topStudents(Builder $lessonIds, int $limit): Collection
    {
        return static::pointTotals($lessonIds)
            ->with('user:id,name,avatar')
            ->havingRaw('SUM(score) > 0')
            ->orderByDesc('points')
            ->orderBy('user_id')
            ->limit($limit)
            ->get();
    }

    /**
     * Sum the scores of each student over the given lessons. Admins do not compete.
     *
     * @param  Builder<Lesson>  $lessonIds  A query that selects the ids of the lessons.
     * @return Builder<LessonProgress>
     */
    public static function pointTotals(Builder $lessonIds): Builder
    {
        return static::query()
            ->select('user_id')
            ->selectRaw('ROUND(SUM(score), 2) as points')
            ->withCasts(['points' => 'float'])
            ->whereIn('lesson_id', $lessonIds)
            ->whereRelation('user', 'role', UserRole::User)
            ->groupBy('user_id');
    }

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

    public function isDone(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Get the share of correct answers, from 0 to 100.
     *
     * @return Attribute<int, never>
     */
    protected function percent(): Attribute
    {
        return Attribute::get(fn (): int => self::percentOf($this->correct_count, $this->total_questions));
    }

    public static function percentOf(int $correctCount, int $totalQuestions): int
    {
        return $totalQuestions > 0 ? min(100, intdiv($correctCount * 100, $totalQuestions)) : 0;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'correct_count' => 'integer',
            'total_questions' => 'integer',
            'score' => 'float',
            'duration_seconds' => 'integer',
            'completed_at' => 'datetime',
        ];
    }
}
