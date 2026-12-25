<?php

namespace Database\Factories;

use App\Models\Lesson;
use App\Models\PracticeAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PracticeAttempt>
 */
class PracticeAttemptFactory extends Factory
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
            'started_at' => now()->subMinutes(5),
            'completed_at' => now(),
            'duration_seconds' => 300,
            'correct_count' => 8,
            'total_questions' => 10,
            'score' => 8,
        ];
    }
}
