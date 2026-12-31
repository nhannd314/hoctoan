<?php

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create(['name' => 'Minh An']);
});

function scorePoints(User $user, float $points, ?Lesson $lesson = null): void
{
    LessonProgress::factory()->for($user)->for($lesson ?? Lesson::factory())->done($points)->create();
}

test('guests see the leaderboard', function () {
    scorePoints($this->user, 9);

    $this->get(route('home'))
        ->assertSeeInOrder(['Top 10 toàn trường', 'Minh An', 'Nhà toán học'])
        ->assertDontSee('(em)');
});

test('students are ranked by their points over all courses, with a title for each place', function () {
    foreach (['Một' => 70, 'Hai' => 60, 'Ba' => 50, 'Bốn' => 40, 'Năm' => 30, 'Sáu' => 20] as $name => $points) {
        scorePoints(User::factory()->create(['name' => "Bạn {$name}"]), $points);
    }
    scorePoints($this->user, 8.5);
    scorePoints($this->user, 9);

    $this->actingAs($this->user)->get(route('home'))->assertSeeInOrder([
        'Bạn Một', 'Nhà toán học', '70',
        'Bạn Hai', 'Giáo sư',
        'Bạn Ba', 'Tiến sĩ',
        'Bạn Bốn', 'Thạc sĩ',
        'Bạn Năm', 'Cử nhân',
        'Bạn Sáu', 'Học sinh xuất sắc',
        'Minh An (em)', 'Học sinh xuất sắc', '17,5',
    ]);
});

test('students with the same points share the place and the title', function () {
    scorePoints($this->user, 9);
    scorePoints(User::factory()->create(['name' => 'Gia Huy']), 9);
    scorePoints(User::factory()->create(['name' => 'Bảo Ngọc']), 8);

    $this->actingAs($this->user)->get(route('home'))
        ->assertSeeInOrder(['Minh An (em)', 'Nhà toán học', 'Gia Huy', 'Nhà toán học', 'Bảo Ngọc', 'Tiến sĩ'])
        ->assertDontSee('Giáo sư');
});

test('only the best ten students are listed', function () {
    foreach (range(1, 10) as $points) {
        scorePoints(User::factory()->create(), $points + 10);
    }
    scorePoints($this->user, 1);

    $this->actingAs($this->user)->get(route('home'))->assertDontSee('Minh An (em)');
});

test('admins and lessons that are not open do not count', function () {
    scorePoints(User::factory()->admin()->create(['name' => 'Quản trị']), 10);
    scorePoints(User::factory()->create(['name' => 'Bài nháp']), 10, Lesson::factory()->unpublished()->create());
    $hidden = Unit::factory()->for(Course::factory()->state(['is_published' => false]))->create();
    scorePoints(User::factory()->create(['name' => 'Khóa ẩn']), 10, Lesson::factory()->for($hidden)->create());

    $this->actingAs($this->user)->get(route('home'))
        ->assertSee('Bảng xếp hạng đang chờ bạn đầu tiên.')
        ->assertDontSee('Quản trị')
        ->assertDontSee('Bài nháp')
        ->assertDontSee('Khóa ẩn');
});

test('students are listed with their avatar', function () {
    $this->user->update(['avatar' => 'avatars/minh-an.jpg']);
    scorePoints($this->user, 9);

    $this->get(route('home'))->assertSee('avatars/minh-an.jpg');
});
