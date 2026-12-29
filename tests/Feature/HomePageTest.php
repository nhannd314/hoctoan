<?php

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('home page shows a card for each published course in order', function () {
    Course::factory()->create(['title' => 'Toán lớp 2', 'position' => 2, 'description' => 'Bảng nhân 2 và 5']);
    Course::factory()->create(['title' => 'Toán lớp 1', 'position' => 1, 'thumbnail' => 'courses/one.png']);
    Course::factory()->unpublished()->create(['title' => 'Bản nháp']);

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['courses/one.png', 'Toán lớp 1', 'Toán lớp 2', 'Bảng nhân 2 và 5'])
        ->assertDontSee('Bản nháp');
});

test('home page explains when there are no courses yet', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Khóa học đang được chuẩn bị')
        ->assertDontSee('Vào học')
        ->assertDontSee('Bài học mới');
});

test('home page lists the six newest lessons, newest first, with a link to each', function () {
    $unit = Unit::factory()->for(Course::factory()->create(['title' => 'Toán lớp 3']))->create(['title' => 'Bảng nhân']);
    $lessons = collect(range(1, 7))->map(fn (int $day) => Lesson::factory()->for($unit)->create([
        'title' => "Bài số {$day}",
        'created_at' => now()->subDays(10 - $day),
    ]));

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['Bài học mới', 'Toán lớp 3', 'Bài số 7', 'Bảng nhân', 'Bài số 6', 'Bài số 5', 'Bài số 4', 'Bài số 3', 'Bài số 2'])
        ->assertSee('href="'.route('courses.lessons.show', [$unit->course, $lessons->last()]).'"', false)
        ->assertDontSee('Bài số 1');
});

test('home page hides new lessons that students cannot open', function () {
    Lesson::factory()->unpublished()->create(['title' => 'Bài nháp']);
    Lesson::factory()
        ->for(Unit::factory()->for(Course::factory()->unpublished()))
        ->create(['title' => 'Bài trong khóa nháp']);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Bài học mới')
        ->assertDontSee('Bài nháp')
        ->assertDontSee('Bài trong khóa nháp');
});

test('home page shows one question from the try-out list with its options and answer', function () {
    foreach (config('try-questions') as $question) {
        expect($question['options'])->toHaveCount(4)->toContain($question['answer'])
            ->and(array_unique($question['options']))->toHaveCount(4);

        config(['try-questions' => [$question]]);

        $this->get('/')
            ->assertOk()
            ->assertViewHas('tryQuestion', $question)
            ->assertSeeInOrder([
                $question['question'],
                ...$question['options'],
                $question['hint'],
                $question['explanation'],
                $question['retry'],
            ]);
    }
});
