<?php

namespace App\Models;

use App\Enums\UserRole;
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
     * Find a lesson's unit and its numbers in the published outline, which needs to be loaded.
     *
     * @return array{unit: Unit, unitNumber: int, number: int}
     */
    public function placeOf(Lesson $lesson): array
    {
        $unit = $this->units->find($lesson->unit_id);

        return [
            'unit' => $unit,
            'unitNumber' => $this->units->search($unit) + 1,
            'number' => $unit->lessons->search(fn (Lesson $item): bool => $item->is($lesson)) + 1,
        ];
    }

    /**
     * Total a student's progress, points and rank over all lessons. Needs the published outline to be loaded.
     *
     * @param  Collection<int, LessonProgress>  $progress  The student's progress in the published lessons, by lesson id.
     * @return array{percent: int, doneCount: int, total: int, points: float, averageScore: float, rank: int|null, nextRank: int|null, pointsToNextRank: int|null, leaderboard: Collection<int, LessonProgress>}
     */
    public function resultsFor(User $user, Collection $progress): array
    {
        $lessons = $this->units->flatMap->lessons;
        $points = round((float) $progress->sum('score'), 2);
        $totalsAbove = $points > 0 && ! $user->isAdmin() ? $this->pointTotalsAbove($points) : null;
        $nextTotal = $totalsAbove?->first();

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
            'pointsToNextRank' => $nextTotal === null ? null : (int) floor(round($nextTotal - $points, 2)) + 1,
            'leaderboard' => $this->leaderboard(self::LEADERBOARD_SIZE),
        ];
    }

    /**
     * Get the students with the most points in this course.
     *
     * @return Collection<int, LessonProgress> Rows with a user_id, the summed points and the user.
     */
    public function leaderboard(int $limit): Collection
    {
        return $this->pointTotals()
            ->with('user:id,name')
            ->havingRaw('SUM(score) > 0')
            ->orderByDesc('points')
            ->orderBy('user_id')
            ->limit($limit)
            ->get();
    }

    /**
     * Get the totals above the given number of points, closest first.
     *
     * @return SupportCollection<int, float>
     */
    public function pointTotalsAbove(float $points): SupportCollection
    {
        return $this->pointTotals()
            ->havingRaw('ROUND(SUM(score) * 100) > ?', [(int) round($points * 100)])
            ->orderBy('points')
            ->get()
            ->pluck('points');
    }

    /**
     * Sum the scores of each student over the published lessons. Admins do not compete.
     *
     * @return Builder<LessonProgress>
     */
    private function pointTotals(): Builder
    {
        return LessonProgress::query()
            ->select('user_id')
            ->selectRaw('ROUND(SUM(score), 2) as points')
            ->withCasts(['points' => 'float'])
            ->whereIn('lesson_id', Lesson::published()->whereRelation('unit', 'course_id', $this->id)->select('id'))
            ->whereRelation('user', 'role', UserRole::User)
            ->groupBy('user_id');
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
