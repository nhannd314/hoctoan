<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    /**
     * Show a published course with the student's progress, points and rank.
     */
    public function show(Request $request, Course $course): View
    {
        abort_unless($course->is_published, 404);

        $user = $request->user();
        $lessons = $course->loadPublishedOutline()->units->flatMap->lessons;
        $progress = $user->progressIn($lessons);

        return view('courses.show', [
            'course' => $course,
            'lessons' => $lessons,
            'progress' => $progress,
            'nextLesson' => $lessons->first(fn (Lesson $lesson): bool => ! $progress->get($lesson->id)?->isDone()),
            'results' => $course->resultsFor($user, $progress),
        ]);
    }
}
