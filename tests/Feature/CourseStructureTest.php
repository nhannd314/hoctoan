<?php

use App\Enums\Grade;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('course lessons are ordered by unit position and then lesson position', function () {
    $course = Course::factory()->create();
    $secondUnit = Unit::factory()->for($course)->create(['position' => 2]);
    $firstUnit = Unit::factory()->for($course)->create(['position' => 1]);
    Lesson::factory()->for($secondUnit)->create(['title' => 'C', 'position' => 1]);
    Lesson::factory()->for($firstUnit)->create(['title' => 'B', 'position' => 2]);
    Lesson::factory()->for($firstUnit)->create(['title' => 'A', 'position' => 1]);
    Lesson::factory()->create(['title' => 'Other course']);

    expect($course->lessons->pluck('title')->all())->toBe(['A', 'B', 'C'])
        ->and($course->units->modelKeys())->toBe([$firstUnit->id, $secondUnit->id])
        ->and($firstUnit->lessons->pluck('title')->all())->toBe(['A', 'B']);
});

test('deleting a course deletes its units and lessons', function () {
    $lesson = Lesson::factory()->create();

    $lesson->unit->course->delete();

    $this->assertModelMissing($lesson->unit);
    $this->assertModelMissing($lesson);
});

test('published scope excludes drafts', function (string $modelClass) {
    $published = $modelClass::factory()->create();
    $modelClass::factory()->unpublished()->create();

    expect($modelClass::published()->pluck('id')->all())->toBe([$published->id]);
})->with([
    'course' => [Course::class],
    'lesson' => [Lesson::class],
]);

test('user profile fields are saved', function () {
    $user = User::factory()->create();

    $user->update([
        'phone' => '0912345678',
        'parent_name' => 'Nguyễn Văn A',
        'avatar' => 'avatars/student.png',
        'grade' => 3,
    ]);

    expect($user->fresh())
        ->phone->toBe('0912345678')
        ->parent_name->toBe('Nguyễn Văn A')
        ->avatar->toBe('avatars/student.png')
        ->grade->toBe(Grade::Three);
});

test('database seeder creates the sample course', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Course::firstWhere('slug', 'toan-lop-1')->lessons)->toHaveCount(8);
});
