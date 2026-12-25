<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\PracticeAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;

class PracticeAnswerController extends Controller
{
    /**
     * Grade an answer and keep it in the session. The last answer saves the whole practice at once.
     */
    public function store(Request $request, Course $course, Lesson $lesson): JsonResponse
    {
        abort_unless($course->is_published && $lesson->is_published, 404);

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'question_id' => ['required', 'integer'],
            'answer' => ['required', 'string', 'max:255'],
        ]);

        $sessionKey = "practice.{$lesson->id}";
        $run = $request->session()->get($sessionKey);
        abort_unless($run && $run['token'] === $validated['token'], 409);

        $question = $lesson->questions()->whereKey($run['question_ids'])->findOrFail($validated['question_id']);

        // Only the first answer counts. Sending it again, after a lost response, returns the same result.
        $run['answers'][$question->id] ??= [
            'question_id' => $question->id,
            'answer' => $validated['answer'],
            'is_correct' => $question->isCorrect($validated['answer']),
        ];

        $remainingIds = array_diff($run['question_ids'], array_keys($run['answers']));

        if ($run['attempt_id'] === null && $lesson->questions()->whereKey($remainingIds)->doesntExist()) {
            $run['attempt_id'] = PracticeAttempt::record(
                $request->user(),
                $lesson,
                Date::createFromTimestamp($run['started_at'], config('app.timezone')),
                array_values($run['answers']),
            )->id;
        }

        $request->session()->put($sessionKey, $run);
        $answer = $run['answers'][$question->id];

        return response()->json([
            'answer' => $answer['answer'],
            'isCorrect' => $answer['is_correct'],
            'correctAnswer' => $question->correctAnswers()[0],
            'explanation' => $question->explanation,
            'correctCount' => count(array_filter(array_column($run['answers'], 'is_correct'))),
            'resultUrl' => $run['attempt_id'] === null ? null : route('practice.show', $run['attempt_id']),
        ]);
    }
}
