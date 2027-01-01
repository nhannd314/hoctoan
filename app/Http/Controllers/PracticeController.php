<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\PracticeAttempt;
use App\Models\Question;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PracticeController extends Controller
{
    /**
     * Start the practice of a lesson from the first question. Until the last answer it only exists in the session, so
     * leaving halfway saves nothing. Opening the page again replaces the run that was going on.
     */
    public function create(Request $request, Course $course, Lesson $lesson): View
    {
        abort_unless($course->is_published && $lesson->is_published, 404);

        $questions = $lesson->questions;
        abort_if($questions->isEmpty(), 404);

        $run = [
            'token' => Str::random(20),
            'started_at' => now()->getTimestamp(),
            'question_ids' => $questions->modelKeys(),
            'answers' => [],
            'attempt_id' => null,
        ];
        $request->session()->put("practice.{$lesson->id}", $run);

        return $this->page($request, $course, $lesson, [
            'attempt' => null,
            'questions' => $questions->map(fn (Question $question): array => $question->toStudentArray()),
            'token' => $run['token'],
        ]);
    }

    /**
     * Show the result of a completed practice.
     */
    public function show(Request $request, PracticeAttempt $practiceAttempt): View
    {
        abort_unless($practiceAttempt->isAvailableTo($request->user()), 404);

        $lesson = $practiceAttempt->lesson;

        return $this->page($request, $lesson->unit->course, $lesson, ['attempt' => $practiceAttempt]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(Request $request, Course $course, Lesson $lesson, array $data): View
    {
        $user = $request->user();
        $lessons = $course->loadPublishedOutline()->units->flatMap->lessons;

        return view('practice.show', [
            'course' => $course,
            'lesson' => $lesson,
            ...$course->placeOf($lesson),
            'results' => $course->resultsFor($user, $user->progressIn($lessons), $lesson),
            ...$data,
        ]);
    }
}
