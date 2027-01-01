<?php

namespace App\Models;

use App\Models\Concerns\HasPosition;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection as SupportCollection;

#[Fillable(['title', 'slug', 'description', 'thumbnail', 'position', 'is_published'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory, HasPosition;

    private const LEADERBOARD_SIZE = 5;

    /**
     * @return HasMany<Unit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class)->orderBy('position');
    }

    /**
     * @return HasManyThrough<Lesson, Unit, $this>
     */
    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Unit::class)
            ->orderBy('units.position')
            ->orderBy('lessons.position');
    }

    /**
     * Load the units that have published lessons, with those lessons in learning order, with a question count and
     * without their content.
     */
    public function loadPublishedOutline(): static
    {
        return $this->load([
            'units' => fn (HasMany $query) => $query->whereHas('lessons', fn (Builder $query) => $query->published()),
            'units.lessons' => fn (HasMany $query) => $query->published()->select(['id', 'unit_id', 'title', 'position'])->withCount('questions'),
        ]);
    }

    /**
     * Find a lesson's unit and its numbers in the published outline, which needs to be loaded. Lessons are
     * numbered through the whole course.
     *
     * @return array{unit: Unit, unitNumber: int, number: int}
     */
    public function placeOf(Lesson $lesson): array
    {
        $unit = $this->units->find($lesson->unit_id);

        return [
            'unit' => $unit,
            'unitNumber' => $this->units->search($unit) + 1,
            'number' => $this->units->flatMap->lessons->search(fn (Lesson $item): bool => $item->is($lesson)) + 1,
        ];
    }

    /**
     * Total a student's progress over all lessons. Points, rank and leaderboard cover the whole course, or only the
     * given lesson. Needs the published outline to be loaded.
     *
     * @param  Collection<int, LessonProgress>  $progress  The student's progress in the published lessons, by lesson id.
     * @return array{percent: int, doneCount: int, total: int, points: float, averageScore: float, rank: int|null, nextRank: int|null, pointsToNextRank: int|float|null, leaderboard: Collection<int, LessonProgress>}
     */
    public function resultsFor(User $user, Collection $progress, ?Lesson $lesson = null): array
    {
        $lessons = $this->units->flatMap->lessons;
        $rankedLessonIds = $lesson ? Lesson::query()->whereKey($lesson->id)->select('id') : $this->publishedLessonIds();
        $points = round((float) ($lesson ? $progress->get($lesson->id)?->score : $progress->sum('score')), 2);
        $totalsAbove = $points > 0 && ! $user->isAdmin() ? $this->pointTotalsAbove($rankedLessonIds, $points) : null;
        $nextTotal = $totalsAbove?->first();
        $pointsToNextTotal = $nextTotal === null ? null : round($nextTotal - $points, 2);

        return [
            'percent' => LessonProgress::percentOf(
                (int) $progress->sum('correct_count'),
                (int) $lessons->sum(fn (Lesson $lesson): int => $progress->get($lesson->id)->total_questions ?? $lesson->questions_count),
            ),
            'doneCount' => $progress->filter(fn (LessonProgress $item): bool => $item->isDone())->count(),
            'total' => $lessons->count(),
            'points' => $points,
            'averageScore' => round($progress->whereNotNull('score')->avg('score') ?? 0, 1),
            'rank' => $totalsAbove === null ? null : $totalsAbove->count() + 1,
            'nextRank' => $nextTotal === null ? null : $totalsAbove->filter(fn (float $total): bool => $total > $nextTotal)->count() + 1,
            // A lesson's score has a maximum, so rounding up could ask for more points than there are.
            'pointsToNextRank' => $pointsToNextTotal === null || $lesson ? $pointsToNextTotal : (int) floor($pointsToNextTotal) + 1,
            'leaderboard' => LessonProgress::topStudents($rankedLessonIds, self::LEADERBOARD_SIZE),
        ];
    }

    /**
     * Get the totals in the given lessons above the given number of points, closest first.
     *
     * @param  Builder<Lesson>  $lessonIds  A query that selects the ids of the lessons.
     * @return SupportCollection<int, float>
     */
    private function pointTotalsAbove(Builder $lessonIds, float $points): SupportCollection
    {
        return LessonProgress::pointTotals($lessonIds)
            ->havingRaw('ROUND(SUM(score) * 100) > ?', [(int) round($points * 100)])
            ->orderBy('points')
            ->get()
            ->pluck('points');
    }

    /**
     * @return Builder<Lesson>
     */
    private function publishedLessonIds(): Builder
    {
        return Lesson::published()->whereRelation('unit', 'course_id', $this->id)->select('id');
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_published' => 'boolean',
        ];
    }
}
