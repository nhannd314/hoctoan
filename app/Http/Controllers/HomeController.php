<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class HomeController extends Controller
{
    private const NEW_LESSONS_COUNT = 6;

    /**
     * Show the published courses and the newest lessons in them.
     */
    public function __invoke(): View
    {
        $courses = Course::published()
            ->orderBy('position')
            ->get();

        $newLessons = Lesson::published()
            ->whereHas('unit.course', fn (Builder $query) => $query->published())
            ->select(['id', 'unit_id', 'title', 'created_at'])
            ->with(['unit:id,course_id,title', 'unit.course:id,title,slug'])
            ->latest()
            ->latest('id')
            ->limit(self::NEW_LESSONS_COUNT)
            ->get();

        return view('home', ['courses' => $courses, 'newLessons' => $newLessons]);
    }
}
