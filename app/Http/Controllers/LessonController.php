<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    /**
     * Show a published lesson with links to the lessons around it.
     */
    public function show(Request $request, Course $course, Lesson $lesson): View
    {
        abort_unless($course->is_published && $lesson->is_published, 404);

        $lessons = $course->loadPublishedOutline()->units->flatMap->lessons;
        $index = $lessons->search(fn (Lesson $item): bool => $item->is($lesson));
        $user = $request->user();

        return view('lessons.show', [
            'course' => $course,
            'lesson' => $lesson,
            ...$course->placeOf($lesson),
            'hasQuestions' => $lesson->questions()->exists(),
            'previousLesson' => $lessons->get($index - 1),
            'nextLesson' => $lessons->get($index + 1),
            'results' => $course->resultsFor($user, $user->progressIn($lessons), $lesson),
        ]);
    }
}
