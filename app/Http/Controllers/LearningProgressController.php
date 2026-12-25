<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class LearningProgressController extends Controller
{
    private const RECENT_LESSONS = 20;

    /**
     * Show the student's totals and the lessons practised most recently. Only finished practices are recorded, so a
     * lesson that was just read does not appear.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $isOpen = fn (Builder $lessons): Builder => $lessons->published()
            ->whereHas('unit.course', fn (Builder $course): Builder => $course->published());

        $recent = $user->practiceAttempts()
            ->whereHas('lesson', $isOpen)
            ->selectRaw('lesson_id, max(completed_at) as last_practiced_at')
            ->groupBy('lesson_id')
            ->orderByDesc('last_practiced_at')
            ->limit(self::RECENT_LESSONS)
            ->toBase()
            ->pluck('last_practiced_at', 'lesson_id');

        $lessons = Lesson::query()->with('unit.course')->findMany($recent->keys())->keyBy('id');
        $lessons->pluck('unit.course')->unique('id')->each->loadPublishedOutline();
        $courses = $lessons->pluck('unit.course')->unique('id')->keyBy('id');

        $progress = $user->lessonProgress()->whereHas('lesson', $isOpen)->get()->keyBy('lesson_id');

        return view('progress.show', [
            'doneCount' => $progress->filter->isDone()->count(),
            'points' => $progress->sum('score'),
            'attemptCount' => $user->practiceAttempts()->whereHas('lesson', $isOpen)->count(),
            'recentLessons' => $recent->map(function (string $practicedAt, int $lessonId) use ($lessons, $courses, $progress): array {
                $lesson = $lessons[$lessonId];
                $course = $courses[$lesson->unit->course_id];

                return [
                    'lesson' => $lesson,
                    'course' => $course,
                    ...$course->placeOf($lesson),
                    'progress' => $progress->get($lessonId),
                    // Stored in UTC, shown in the students' own time.
                    'practicedAt' => CarbonImmutable::parse($practicedAt, 'UTC')->setTimezone('Asia/Ho_Chi_Minh'),
                ];
            })->values(),
        ]);
    }
}
