<?php

namespace Database\Factories;

use App\Models\PracticeAnswer;
use App\Models\PracticeAttempt;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PracticeAnswer>
 */
class PracticeAnswerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'practice_attempt_id' => PracticeAttempt::factory(),
            'question_id' => fn (array $attributes) => Question::factory()->state([
                'lesson_id' => PracticeAttempt::find($attributes['practice_attempt_id'])->lesson_id,
            ]),
            'answer' => '24',
            'is_correct' => true,
        ];
    }
}
