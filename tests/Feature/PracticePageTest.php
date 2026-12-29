<?php

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\PracticeAttempt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->freezeSecond();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->lesson = Lesson::factory()->create(['title' => 'Bảng nhân 8', 'standard_seconds' => 100]);
    $this->course = $this->lesson->unit->course;
    $this->choice = Question::factory()->for($this->lesson)->create(['content' => '<p>8 × 3 = ?</p>']);
    $this->fill = Question::factory()->for($this->lesson)->fill('9', 'chín')->create(['content' => '<p>8 × ___ = 72</p>', 'explanation' => 'Vì 72 : 8 = 9.']);
    $this->startUrl = route('courses.lessons.practice.create', [$this->course, $this->lesson]);
    $this->answerUrl = route('courses.lessons.practice.answers.store', [$this->course, $this->lesson]);
});

/**
 * Send an answer in the run that was started last.
 */
function answer(Question $question, mixed $answer, ?string $token = null): TestResponse
{
    return test()->postJson(test()->answerUrl, [
        'token' => $token ?? session("practice.{$question->lesson_id}.token", 'none'),
        'question_id' => $question->id,
        'answer' => $answer,
    ]);
}

function assertNothingSaved(): void
{
    foreach (['practice_attempts', 'practice_answers', 'lesson_progress'] as $table) {
        test()->assertDatabaseEmpty($table);
    }
}

test('the lesson page links to the practice', function () {
    $this->get(route('courses.lessons.show', [$this->course, $this->lesson]))
        ->assertSee('href="'.$this->startUrl.'"', false)
        ->assertSee('Bắt đầu ôn tập');
});

test('a lesson with questions but no content shows only the practice', function () {
    $this->lesson->update(['content' => null]);

    $this->get(route('courses.lessons.show', [$this->course, $this->lesson]))
        ->assertSee('Bắt đầu ôn tập')
        ->assertDontSee('Nội dung đang được chuẩn bị');
});

test('a lesson without questions cannot be practised', function () {
    Question::query()->delete();

    $this->get(route('courses.lessons.show', [$this->course, $this->lesson]))
        ->assertDontSee('Bắt đầu ôn tập')
        ->assertSee('Phần ôn tập đang được chuẩn bị');
    $this->get($this->startUrl)->assertNotFound();
});

test('the questions are sent without saying which answer is correct', function () {
    $this->get($this->startUrl)
        ->assertOk()
        ->assertSee('Ôn tập chương 1, bài 1')
        ->assertDontSee('is_correct')
        ->assertDontSee('Vì 72 : 8 = 9.');

    expect($this->fill->toStudentArray())->toBe([
        'id' => $this->fill->id,
        'type' => 'fill',
        'content' => '<p>8 × <span data-blank></span> &#61; 72</p>',
        'isMath' => true,
        'isNumeric' => true,
        'options' => [],
        'optionImages' => [],
    ])->and($this->choice->toStudentArray()['options'])->toBe(['21', '24', '32', '16']);
});

test('images are shown in the question and in the result, without unsafe HTML', function () {
    Storage::fake('public')->put('questions/a___b.png', 'x');
    $this->choice->delete();
    $this->fill->update(['content' => '<p>Có ___ quả táo</p><p><img src="old.png" data-id="questions/a___b.png" onerror="alert(1)"></p><script>alert(2)</script>']);
    $url = Storage::disk('public')->url('questions/a___b.png');

    expect($this->fill->toStudentArray()['content'])
        ->toContain('Có <span data-blank></span> quả táo')
        ->toContain('src="'.$url.'"')
        ->not->toContain('alert');

    $this->get($this->startUrl)->assertOk();
    $this->get(answer($this->fill, '8')->json('resultUrl'))
        ->assertSee('src="'.$url.'"', false)
        ->assertDontSee('alert(');
});

test('nothing is saved until the last answer', function () {
    $this->get($this->startUrl);
    answer($this->choice, '24')
        ->assertOk()
        ->assertJson(['isCorrect' => true, 'correctAnswer' => '24', 'correctCount' => 1, 'resultUrl' => null]);
    assertNothingSaved();

    $this->travel(50)->seconds();
    $response = answer($this->fill, ' CHÍN ')
        ->assertOk()
        ->assertJson(['isCorrect' => true, 'correctAnswer' => '9', 'explanation' => 'Vì 72 : 8 = 9.', 'correctCount' => 2]);

    expect(LessonProgress::sole())->percent->toBe(100)->score->toBe(2.2)->isDone()->toBeTrue()
        ->and(PracticeAttempt::sole()->answers()->count())->toBe(2);
    $this->get($response->json('resultUrl'))
        ->assertOk()
        ->assertSee('Tuyệt vời, em đúng hết!')
        ->assertSeeInOrder(['2,2', '2/2', '00:50', 'cộng thêm 10% điểm', 'Về khóa học', 'Làm lại'])
        ->assertDontSee('Câu cần xem lại');
});

test('leaving halfway and coming back starts over with a new clock', function () {
    $this->get($this->startUrl);
    $oldToken = session("practice.{$this->lesson->id}.token");
    answer($this->choice, '21');
    $this->travel(1)->hours();

    $this->get($this->startUrl)->assertSee('8 × 3');
    answer($this->fill, '9', $oldToken)->assertConflict();
    answer($this->fill, '9')->assertJson(['correctCount' => 1, 'resultUrl' => null]);
    assertNothingSaved();

    $this->travel(50)->seconds();
    answer($this->choice, '24');
    expect(PracticeAttempt::sole())->correct_count->toBe(2)->duration_seconds->toBe(50);
});

test('leaving halfway keeps the earlier result', function () {
    $this->get($this->startUrl);
    answer($this->choice, '24');
    answer($this->fill, '9');
    $before = LessonProgress::sole()->toArray();

    $this->get($this->startUrl);
    answer($this->choice, '21');

    expect(LessonProgress::sole()->toArray())->toBe($before)
        ->and(PracticeAttempt::count())->toBe(1);
});

test('only the first answer counts and sending the last one again saves nothing twice', function () {
    $this->get($this->startUrl);
    answer($this->choice, '21');
    answer($this->choice, '24')->assertJson(['answer' => '21', 'isCorrect' => false, 'correctCount' => 0]);

    $resultUrl = answer($this->fill, '9')->json('resultUrl');
    expect(answer($this->fill, '9')->json('resultUrl'))->toBe($resultUrl)->not->toBeNull()
        ->and(PracticeAttempt::count())->toBe(1);
});

test('the result lists the wrong answers and the points lost by being slow', function () {
    $this->get($this->startUrl);
    $this->travel(200)->seconds();
    answer($this->choice, '24');

    $this->get(answer($this->fill, '<b>8</b>')->json('resultUrl'))
        ->assertSee('Em cố gắng lên nhé!')
        ->assertSeeInOrder(['0,9', '1/2', '03:20', 'bị trừ 10% điểm', 'Câu cần xem lại', '8 × ___ = 72'])
        ->assertSeeText('Em trả lời <b>8</b>, đáp án là 9. Vì 72 : 8 = 9.')
        ->assertSeeInOrder(['text-danger">&lt;b&gt;8&lt;/b&gt;<', 'text-success">9<'], false)
        ->assertDontSee('8 × 3');
});

test('questions deleted during the practice do not block the result', function () {
    $third = Question::factory()->for($this->lesson)->create();
    $this->get($this->startUrl);
    answer($this->choice, '24');
    $this->choice->delete();
    $third->delete();

    expect(answer($this->fill, '9')->json('resultUrl'))->not->toBeNull()
        ->and(PracticeAttempt::sole())->correct_count->toBe(2)->total_questions->toBe(2);
});

test('invalid answers are rejected', function () {
    answer($this->choice, '24')->assertConflict();

    $this->get($this->startUrl);
    answer($this->choice, ' ')->assertJsonValidationErrors('answer');
    answer($this->choice, ['24'])->assertJsonValidationErrors('answer');
    $this->postJson($this->answerUrl, [
        'token' => session("practice.{$this->lesson->id}.token"),
        'question_id' => Question::factory()->create()->id,
        'answer' => '24',
    ])->assertNotFound();
    assertNothingSaved();
});

test('results are only open to their owner while the lesson is published', function () {
    $resultUrl = route('practice.show', PracticeAttempt::factory()->for($this->user)->for($this->lesson)->create());
    $this->get($resultUrl)->assertOk();

    $this->actingAs(User::factory()->create());
    $this->get($resultUrl)->assertNotFound();

    $this->actingAs($this->user);
    $this->get($this->startUrl)->assertOk();
    $this->lesson->update(['is_published' => false]);
    $this->get($resultUrl)->assertNotFound();
    $this->get($this->startUrl)->assertNotFound();
    answer($this->choice, '24')->assertNotFound();

    auth()->logout();
    $this->get($resultUrl)->assertRedirect(route('login'));
    $this->get($this->startUrl)->assertRedirect(route('login'));
});
