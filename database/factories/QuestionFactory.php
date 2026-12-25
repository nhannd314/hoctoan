<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_id' => Lesson::factory(),
            'type' => QuestionType::Choice,
            'content' => '<p>8 × 3 = ?</p>',
            'answers' => [
                ['text' => '21', 'is_correct' => false],
                ['text' => '24', 'is_correct' => true],
                ['text' => '32', 'is_correct' => false],
                ['text' => '16', 'is_correct' => false],
            ],
            'explanation' => '8 được lấy 3 lần: 8 + 8 + 8 = 24.',
        ];
    }

    /**
     * Indicate that the answer is typed in, with every accepted spelling.
     */
    public function fill(string ...$accepted): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => QuestionType::Fill,
            'answers' => array_map(
                fn (string $text): array => ['text' => $text, 'is_correct' => true],
                $accepted ?: ['24', 'hai mươi tư'],
            ),
        ]);
    }
}
