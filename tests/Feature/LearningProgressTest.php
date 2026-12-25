<?php

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\PracticeAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-03-10 05:00:00');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

/**
 * Record one practice of a lesson for the student.
 */
function practised(Lesson $lesson, string $completedAt, ?User $user = null): void
{
    PracticeAttempt::factory()->for($user ?? test()->user)->for($lesson)->create(['completed_at' => $completedAt]);
}

test('guests are sent to the login page', function () {
    auth()->logout();

    $this->get('/tien-do')->assertRedirect(route('login'));
});

test('a student without any practice is invited to start', function () {
    $this->get('/tien-do')->assertOk()->assertSee('Em chưa ôn tập bài nào');
});

test('lessons are listed once each, the most recently practised first, with the totals', function () {
    $older = Lesson::factory()->create(['title' => 'Phép cộng']);
    $newer = Lesson::factory()->create(['title' => 'Phép trừ']);
    practised($older, '2026-03-01 08:00:00');
    practised($newer, '2026-03-09 08:00:00');
    practised($older, '2026-03-10 02:00:00');
    LessonProgress::factory()->for($this->user)->for($older)->done(8.5)->create();
    LessonProgress::factory()->for($this->user)->for($newer)->create();

    $response = $this->get('/tien-do')
        ->assertOk()
        ->assertSeeInOrder(['bài đã xong', 'Bài học gần đây', 'Phép cộng', 'Phép trừ'])
        ->assertSeeInOrder(['Hôm nay, 09:00', 'Hôm qua, 15:00'])
        ->assertViewHas('doneCount', 1)
        ->assertViewHas('points', 8.5)
        ->assertViewHas('attemptCount', 3);

    expect($response->viewData('recentLessons'))->toHaveCount(2);
});

test('other students and unpublished lessons are left out', function () {
    practised(Lesson::factory()->create(['title' => 'Bài của bạn khác']), '2026-03-09 08:00:00', User::factory()->create());
    practised(Lesson::factory()->create(['title' => 'Bài đã ẩn', 'is_published' => false]), '2026-03-09 08:00:00');

    $this->get('/tien-do')
        ->assertDontSee('Bài của bạn khác')
        ->assertDontSee('Bài đã ẩn')
        ->assertViewHas('attemptCount', 0);
});

test('the account menu links to the progress page', function () {
    $this->get('/')->assertSee('href="'.route('progress.show').'"', false)->assertSee('Tiến độ học');
});
