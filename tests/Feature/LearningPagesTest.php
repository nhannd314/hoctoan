<?php

use App\Filament\Resources\Lessons\LessonResource;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Question;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create(['name' => 'Minh An']);
    $this->actingAs($this->user);
    $this->course = Course::factory()->create(['title' => 'Toán lớp 1', 'slug' => 'toan-lop-1']);
    $secondUnit = Unit::factory()->for($this->course)->create(['title' => 'Phép cộng', 'position' => 2]);
    $firstUnit = Unit::factory()->for($this->course)->create(['title' => 'Các số', 'position' => 1]);
    $this->last = Lesson::factory()->for($secondUnit)->create(['title' => 'Cộng trong phạm vi 10', 'position' => 1]);
    $this->middle = Lesson::factory()->for($firstUnit)->create(['title' => 'So sánh số', 'position' => 3]);
    $this->draft = Lesson::factory()->for($firstUnit)->unpublished()->create(['title' => 'Bài nháp', 'position' => 2]);
    $this->first = Lesson::factory()->for($firstUnit)->create(['title' => 'Đếm đến 10', 'position' => 1]);
});

function lessonUrl(Course $course, Lesson $lesson): string
{
    return route('courses.lessons.show', [$course, $lesson]);
}

test('home page cards link to the course page', function () {
    $this->get('/')->assertSee('href="'.route('courses.show', $this->course).'"', false);
});

test('course page lists units and published lessons in order', function () {
    Unit::factory()->for($this->course)->create(['title' => 'Chương trống']);

    $this->get('/khoa-hoc/toan-lop-1')
        ->assertOk()
        ->assertSeeInOrder([lessonUrl($this->course, $this->first), 'Bắt đầu học', 'Chương 1, bài 1: Đếm đến 10', '2 chương, 3 bài'])
        ->assertSeeInOrder(['Các số', 'Đếm đến 10', 'So sánh số', 'Phép cộng', 'Cộng trong phạm vi 10'])
        ->assertDontSee('Bài nháp')
        ->assertDontSee('Chương trống');
});

test('course page explains when it has no lessons yet', function () {
    $this->get(route('courses.show', Course::factory()->create()))
        ->assertOk()
        ->assertSee('Bài học đang được chuẩn bị')
        ->assertDontSee('Bắt đầu học');
});

test('lesson page links to the lessons around it across units and skips drafts', function () {
    $this->get(lessonUrl($this->course, $this->middle))
        ->assertOk()
        ->assertSee('Chương 1: Các số · Bài 2/3')
        ->assertSeeInOrder([lessonUrl($this->course, $this->first), 'Xem bài trước', lessonUrl($this->course, $this->last), 'Học bài tiếp theo']);
});

test('first and last lessons have no link past the ends', function () {
    $this->get(lessonUrl($this->course, $this->first))->assertDontSee('Xem bài trước')->assertSee('Học bài tiếp theo');
    $this->get(lessonUrl($this->course, $this->last))->assertDontSee('Học bài tiếp theo')->assertSee('Xem lại khóa học');
});

test('lesson content keeps formatting but drops scripts', function () {
    $this->first->update(['content' => '<h2>Đếm</h2><p>Em <strong>đếm</strong> nhé</p><script>alert(1)</script><p><img src="x.png" onerror="alert(2)"></p>']);

    $this->get(lessonUrl($this->course, $this->first))
        ->assertSee('<strong>đếm</strong>', false)
        ->assertDontSee('alert(', false);
});

test('lesson page invites the student to practise after the content', function () {
    $this->first->update(['content' => '<p>Em đếm từ 1 đến 10.</p>']);
    Question::factory()->for($this->first)->create();

    $this->get(lessonUrl($this->course, $this->first))
        ->assertSeeInOrder(['Em đếm từ 1 đến 10.', 'Em đã sẵn sàng chưa?', 'Bắt đầu ôn tập', 'Học bài tiếp theo']);
});

test('lesson page explains when the content is empty', function (?string $content) {
    $this->first->update(['content' => $content]);

    $this->get(lessonUrl($this->course, $this->first))->assertOk()->assertSee('Nội dung đang được chuẩn bị')->assertDontSee('Bắt đầu ôn tập');
})->with([[null], ['<p></p>']]);

test('drafts and lessons from another course are not found', function () {
    $this->get(lessonUrl($this->course, $this->draft))->assertNotFound();
    $this->get(lessonUrl(Course::factory()->create(), $this->first))->assertNotFound();

    $this->course->update(['is_published' => false]);

    $this->get(route('courses.show', $this->course))->assertNotFound();
    $this->get(lessonUrl($this->course, $this->first))->assertNotFound();
});

test('guests must log in and then return to the page they wanted', function () {
    $urls = [route('courses.show', $this->course), lessonUrl($this->course, $this->first)];
    auth()->logout();

    foreach ($urls as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }

    $this->post('/dang-nhap', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect(end($urls));
});

test('course page starts without progress, points or a rank', function () {
    $this->get(route('courses.show', $this->course))
        ->assertSee('Đã xong 0/3 bài')
        ->assertSee('Em chưa có điểm')
        ->assertSee('Em chưa có hạng')
        ->assertSee('Chưa có bạn nào có điểm.')
        ->assertDontSee('Đang học');
});

test('course page continues at the first unfinished lesson and shows own progress', function () {
    LessonProgress::factory()->for($this->user)->for($this->first)->done(90)->create();
    LessonProgress::factory()->for($this->user)->for($this->middle)->create(['correct_count' => 6, 'total_questions' => 10]);
    LessonProgress::factory()->for($this->last)->done(70)->create();
    Question::factory()->count(10)->for($this->last)->create();

    $this->get(route('courses.show', $this->course))
        ->assertSeeInOrder(['Học tiếp', 'Chương 1, bài 2: So sánh số'])
        ->assertSeeInOrder(['Đang học', '1/2 bài', '0 câu hỏi', 'Đã xong · 90 điểm', '100%', 'Đang học', '60%', '0/1 bài'])
        ->assertSeeInOrder(['53%', 'Đã xong 1/3 bài', '90 điểm/bài']);
});

test('course page offers a review once every lesson is done', function () {
    foreach ([$this->first, $this->middle, $this->last] as $lesson) {
        LessonProgress::factory()->for($this->user)->for($lesson)->done()->create();
    }

    $this->get(route('courses.show', $this->course))
        ->assertSee('Ôn lại từ đầu')
        ->assertSee('Hoàn thành')
        ->assertSee('Đã xong 3/3 bài')
        ->assertDontSee('Học tiếp');
});

test('leaderboard ranks students by points in this course', function () {
    $score = fn (User $user, Lesson $lesson, int $points) => LessonProgress::factory()->for($user)->for($lesson)->done($points)->create();
    $score($this->user, $this->first, 80);
    $leader = User::factory()->create(['name' => 'Bảo Ngọc']);
    $score($leader, $this->first, 100);
    $score($leader, $this->middle, 50);
    $score(User::factory()->create(['name' => 'Gia Huy']), $this->first, 90);
    $score(User::factory()->admin()->create(['name' => 'Quản trị']), $this->first, 100);
    $score(User::factory()->create(['name' => 'Khóa khác']), Lesson::factory()->create(), 100);
    $score(User::factory()->create(['name' => 'Chỉ bài nháp']), $this->draft, 100);

    $this->get(route('courses.show', $this->course))
        ->assertViewHas('results.rank', 3)
        ->assertSeeInOrder(['Bảo Ngọc', '150', 'Gia Huy', '90', 'Minh An (em)', '80', 'Thêm 11 điểm nữa là em lên hạng'])
        ->assertViewHas('results.nextRank', 2)
        // The header's leaderboard over all courses also lists names, so only this course's one is checked.
        ->assertViewHas('results.leaderboard', fn ($leaderboard) => $leaderboard->pluck('user.name')->all() === ['Bảo Ngọc', 'Gia Huy', 'Minh An']);
});

test('leaderboard shows the top five and the student below them', function () {
    foreach ([100, 100, 90, 80, 70, 60] as $points) {
        LessonProgress::factory()->for($this->first)->done($points)->create();
    }
    LessonProgress::factory()->for($this->user)->for($this->first)->done(50)->create();

    $this->get(route('courses.show', $this->course))
        ->assertViewHas('results.rank', 7)
        ->assertViewHas('results.nextRank', 6)
        ->assertViewHas('results.leaderboard', fn ($leaderboard) => $leaderboard->pluck('points')->all() === [100.0, 100.0, 90.0, 80.0, 70.0])
        ->assertSeeInOrder(['Bảng xếp hạng', '7', 'Minh An (em)', '50']);
});

test('lesson page ranks students by their score in that lesson only', function () {
    LessonProgress::factory()->for($this->user)->for($this->first)->done(9.5)->create();
    LessonProgress::factory()->for($this->user)->for($this->last)->done(8)->create();
    $leader = User::factory()->create(['name' => 'Bảo Ngọc']);
    LessonProgress::factory()->for($leader)->for($this->first)->done(10)->create();
    LessonProgress::factory()->for(User::factory()->create(['name' => 'Gia Huy']))->for($this->last)->done(10)->create();

    $this->get(lessonUrl($this->course, $this->first))
        ->assertOk()
        ->assertViewHas('results.points', 9.5)
        ->assertViewHas('results.rank', 2)
        ->assertViewHas('results.leaderboard', fn ($leaderboard) => $leaderboard->pluck('points', 'user.name')->all() === ['Bảo Ngọc' => 10.0, 'Minh An' => 9.5])
        ->assertSeeInOrder(['Đã xong 2/3 bài', 'Bảng xếp hạng bài này', 'Bảo Ngọc', '10', 'Minh An (em)', '9,5', 'Thêm 0,5 điểm nữa']);
});

test('lesson page has no points or rank before the student practises that lesson', function () {
    LessonProgress::factory()->for($this->user)->for($this->first)->done(9)->create();

    $this->get(lessonUrl($this->course, $this->middle))
        ->assertSeeInOrder(['Đã xong 1/3 bài', 'Em chưa có điểm', 'Em chưa có hạng', 'Chưa có bạn nào có điểm.']);
});

test('practice page ranks students by their score in that lesson only', function () {
    Question::factory()->for($this->first)->create();
    LessonProgress::factory()->for($this->user)->for($this->first)->done(7)->create();
    LessonProgress::factory()->for($this->last)->done(10)->create();

    $this->get(route('courses.lessons.practice.create', [$this->course, $this->first]))
        ->assertViewHas('results.rank', 1)
        ->assertViewHas('results.leaderboard', fn ($leaderboard) => $leaderboard->pluck('user.name')->all() === ['Minh An']);
});

test('points and rank add up the scores of all lessons', function () {
    LessonProgress::factory()->for($this->user)->for($this->first)->done(8.8)->create();
    LessonProgress::factory()->for($this->user)->for($this->last)->done(7.2)->create();
    $rival = User::factory()->create(['name' => 'Bảo Ngọc']);
    LessonProgress::factory()->for($rival)->for($this->first)->done(9.9)->create();
    LessonProgress::factory()->for($rival)->for($this->last)->done(7.35)->create();
    LessonProgress::factory()->for(User::factory()->create(['name' => 'Gia Huy']))->for($this->first)->done(16)->create();

    $this->get(route('courses.show', $this->course))
        ->assertViewHas('results.points', 16.0)
        ->assertViewHas('results.rank', 2)
        ->assertSeeInOrder(['16', '8 điểm/bài', 'Bảo Ngọc', '17,25', 'Minh An (em)', '16', 'Gia Huy', '16', 'Thêm 2 điểm nữa']);
});

test('only admins get a button to edit the lesson', function () {
    $editUrl = LessonResource::getUrl('edit', ['record' => $this->first], panel: 'admin');

    $this->get(lessonUrl($this->course, $this->first))->assertDontSee($editUrl, false);

    $this->actingAs(User::factory()->admin()->create())
        ->get(lessonUrl($this->course, $this->first))
        ->assertSee('href="'.$editUrl.'"', false)
        ->assertSee('Sửa bài học');
});

test('lessons keep their number through the whole course on every page', function () {
    $this->get(route('courses.show', $this->course))
        ->assertSeeInOrder(['>1</span>', 'Đếm đến 10', '>2</span>', 'So sánh số', '>3</span>', 'Cộng trong phạm vi 10'], false)
        ->assertDontSee('Bài 1');

    $this->get(lessonUrl($this->course, $this->last))->assertSee('Chương 2: Phép cộng · Bài 3/3');
});
