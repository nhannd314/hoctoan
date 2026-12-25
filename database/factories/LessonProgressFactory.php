<?php

namespace Database\Factories;

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonProgress>
 */
class LessonProgressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'lesson_id' => Lesson::factory(),
            'correct_count' => 5,
            'total_questions' => 10,
        ];
    }

    /**
     * Indicate that the lesson is finished with the given score.
     */
    public function done(float $score = 10): static
    {
        return $this->state(fn (array $attributes) => [
            'correct_count' => 10,
            'total_questions' => 10,
            'score' => $score,
            'duration_seconds' => 300,
            'completed_at' => now(),
        ]);
    }
}
