<?php

use App\Enums\QuestionType;
use App\Filament\Resources\Lessons\Actions\ImportQuestionsAction;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\Lessons\RelationManagers\QuestionsRelationManager;
use App\Filament\Resources\Lessons\Schemas\QuestionForm;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->lesson = Lesson::factory()->create();
});

function questionsManager(Lesson $lesson): Testable
{
    return Livewire::test(QuestionsRelationManager::class, ['ownerRecord' => $lesson, 'pageClass' => EditLesson::class]);
}

/**
 * @param  string|list<array<string, mixed>>  $questions
 */
function importQuestions(Lesson $lesson, string|array $questions): Testable
{
    $json = is_string($questions) ? $questions : json_encode($questions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return questionsManager($lesson)->callAction(TestAction::make('importQuestions')->table(), ['json' => $json]);
}

/**
 * @return list<array{text: string, is_correct: bool}>
 */
function accepted(string ...$texts): array
{
    return array_map(fn (string $text): array => ['text' => $text, 'is_correct' => true], $texts);
}

test('lesson page lists its questions', function () {
    $own = Question::factory()->for($this->lesson)->create();
    $other = Question::factory()->create();

    $this->get("/admin/lessons/{$this->lesson->id}/edit")->assertOk()->assertSeeLivewire(QuestionsRelationManager::class);
    questionsManager($this->lesson)->assertCanSeeTableRecords([$own])->assertCanNotSeeTableRecords([$other]);
});

const SQUARE_SVG = "<svg viewBox='0 0 100 80'><script>alert(1)</script><rect width='50' height='50' onclick='alert(2)'/></svg>";

test('questions are imported from JSON after the existing questions', function () {
    Question::factory()->for($this->lesson)->create();
    $json = json_encode([
        ['type' => 'fill', 'question' => '3 < ___', 'answers' => [4, 'bốn'], 'explanation' => 'Vì 3 < 4'],
        ['type' => 'choice', 'question' => '8 × 3 = ?', 'options' => ['21', ['text' => '24', 'correct' => true]]],
    ]);

    importQuestions($this->lesson, "```json\n{$json}\n```")
        ->assertHasNoFormErrors()
        ->assertNotified('Đã thêm 2 câu hỏi');

    [, $fill, $choice] = $this->lesson->questions()->get();

    expect($fill)
        ->type->toBe(QuestionType::Fill)
        ->content->toBe('<p>3 &lt; ___</p>')
        ->answers->toBe(accepted('4', 'bốn'))
        ->explanation->toBe('Vì 3 < 4')
        ->position->toBe(2)
        ->and($choice)
        ->content->toBe('<p>8 × 3 = ?</p>')
        ->answers->toBe([['text' => '21', 'is_correct' => false], ['text' => '24', 'is_correct' => true]])
        ->explanation->toBeNull()
        ->position->toBe(3);
});

test('imported SVG is cleaned and saved as a file, and picture links are kept', function () {
    $disk = Storage::fake('public');

    importQuestions($this->lesson, [[
        'type' => 'choice',
        'question' => 'Hình nào là hình vuông?',
        'svg' => SQUARE_SVG,
        'options' => [['svg' => SQUARE_SVG, 'correct' => true], ['image' => 'https://example.com/tron.PNG']],
    ]])->assertHasNoFormErrors();

    $question = Question::sole();
    [$svgOption, $linkOption] = $question->answers;

    expect($disk->files('questions'))->toHaveCount(2)
        ->and($disk->get($svgOption['image']))
        ->toContain('xmlns="http://www.w3.org/2000/svg"', 'width="100"', 'height="80"', '<rect')
        ->not->toContain('alert')
        ->and($svgOption['text'])->toBe('Hình A')
        ->and($linkOption)->toBe(['text' => 'Hình B', 'is_correct' => false, 'image' => 'https://example.com/tron.PNG'])
        ->and($question->toStudentArray())
        ->content->toContain('<img src="'.$disk->url(''), '.svg"')
        ->optionImages->toBe([$disk->url($svgOption['image']), 'https://example.com/tron.PNG']);
});

test('a picture link for the question is shown to students', function () {
    importQuestions($this->lesson, [['type' => 'fill', 'question' => 'Có ___ quả', 'image' => 'https://example.com/tao.jpg', 'answers' => ['5']]])
        ->assertHasNoFormErrors();

    expect(Question::sole()->toStudentArray()['content'])->toContain('src="https://example.com/tao.jpg"');
});

test('a link to a file of this site is saved as a path', function () {
    $link = Storage::disk('public')->url('uploads/tao.png');

    importQuestions($this->lesson, [['type' => 'choice', 'question' => 'Chọn', 'options' => [['image' => $link, 'correct' => true], '2']]])
        ->assertHasNoFormErrors();

    expect(Question::sole()->answers[0]['image'])->toBe('uploads/tao.png');
});

test('pictures are still there after an imported question is edited and saved', function () {
    Storage::fake('public');
    importQuestions($this->lesson, [[
        'type' => 'choice',
        'question' => 'Chọn hình',
        'svg' => SQUARE_SVG,
        'options' => [['svg' => SQUARE_SVG, 'correct' => true], ['image' => 'https://example.com/a.png']],
    ]]);
    $question = Question::sole();
    $before = $question->toStudentArray();

    questionsManager($this->lesson)
        ->mountAction(TestAction::make(EditAction::class)->table($question))
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect($question->refresh()->toStudentArray())->toBe($before);
});

test('nothing is imported when a question is wrong, and the question is named', function (array $question, string $message) {
    Storage::fake('public');
    $valid = ['type' => 'fill', 'question' => '1 + 1 = ___', 'svg' => SQUARE_SVG, 'answers' => ['2']];

    $component = importQuestions($this->lesson, [$valid, $question])->assertHasFormErrors(['json']);

    expect($component->errors()->first())->toContain("Câu 2: {$message}")
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
    $this->assertDatabaseEmpty('questions');
})->with([
    'unknown type' => [['type' => 'essay', 'question' => 'A'], '"type" phải là'],
    'no question' => [['type' => 'fill', 'answers' => ['1']], 'chưa có nội dung câu hỏi'],
    'fill without a gap' => [['type' => 'fill', 'question' => 'A', 'answers' => ['1']], 'câu điền từ cần đúng một chỗ trống'],
    'no answers' => [['type' => 'fill', 'question' => '___'], 'chưa có đáp án'],
    'one option' => [['type' => 'choice', 'question' => 'A', 'options' => [['text' => '1', 'correct' => true]]], 'cần từ 2 đến 6 lựa chọn'],
    'no correct option' => [['type' => 'choice', 'question' => 'A', 'options' => ['1', '2']], 'cần đánh dấu đúng một đáp án đúng'],
    'broken SVG' => [['type' => 'fill', 'question' => '___', 'svg' => '<svg><rect>', 'answers' => ['1']], 'mã SVG không hợp lệ'],
    'SVG without a size' => [['type' => 'fill', 'question' => '___', 'svg' => '<svg><rect/></svg>', 'answers' => ['1']], 'SVG cần có viewBox'],
    'link that is not a picture' => [['type' => 'fill', 'question' => '___', 'image' => 'https://example.com/a.gif', 'answers' => ['1']], 'link ảnh phải'],
    'script link' => [['type' => 'fill', 'question' => '___', 'image' => 'javascript:alert(1)//a.png', 'answers' => ['1']], 'link ảnh phải'],
]);

test('text that is not a JSON list is rejected', function (string $json, string $message) {
    $component = importQuestions($this->lesson, $json)->assertHasFormErrors(['json']);

    expect($component->errors()->first())->toContain($message);
})->with([
    'not JSON' => ['2 + 2 = `4`', 'Không đọc được JSON'],
    'a single object' => ['{"type": "fill"}', 'JSON phải là một danh sách'],
]);

test('the sample shown under the text box can be imported', function () {
    Storage::fake('public');

    questionsManager($this->lesson)
        ->mountAction(TestAction::make('importQuestions')->table())
        ->assertMountedActionModalSee('JSON mẫu');

    importQuestions($this->lesson, ImportQuestionsAction::SAMPLE_JSON)->assertHasNoFormErrors();

    expect($this->lesson->questions()->count())->toBe(3);
});

test('the questions are previewed before they are added', function () {
    questionsManager($this->lesson)
        ->mountAction(TestAction::make('importQuestions')->table())
        ->fillForm(['json' => json_encode([['type' => 'fill', 'question' => 'Xem trước ___', 'svg' => SQUARE_SVG, 'answers' => ['1']]])])
        ->assertMountedActionModalSee('Xem trước 1 câu')
        ->assertMountedActionModalSeeHtml('data:image/svg+xml;base64,');

    $this->assertDatabaseEmpty('questions');
});

test('a single question can be created', function (QuestionType $type, array $data, array $answers) {
    questionsManager($this->lesson)
        ->callAction(TestAction::make(CreateAction::class)->table(), ['type' => $type, ...$data])
        ->assertHasNoFormErrors();

    expect($this->lesson->questions()->sole())->type->toBe($type)->answers->toBe($answers);
})->with([
    'choice' => [
        QuestionType::Choice,
        ['content' => '<p>2 + 2 = ?</p>', 'answers' => [['text' => '3', 'is_correct' => false], ['text' => ' 4 ', 'is_correct' => true], ['text' => '', 'is_correct' => false]]],
        [['text' => '3', 'is_correct' => false], ['text' => '4', 'is_correct' => true]],
    ],
    'fill' => [
        QuestionType::Fill,
        ['content' => '<p>2 + 2 = ___</p>', 'answers' => [['text' => '4'], ['text' => 'bốn']]],
        [['text' => '4', 'is_correct' => true], ['text' => 'bốn', 'is_correct' => true]],
    ],
]);

test('a single question is validated', function (QuestionType $type, string $content, array $answers, string $field) {
    questionsManager($this->lesson)
        ->callAction(TestAction::make(CreateAction::class)->table(), ['type' => $type, 'content' => $content, 'answers' => $answers])
        ->assertHasFormErrors([$field]);

    $this->assertDatabaseEmpty('questions');
})->with([
    'choice without a correct option' => [QuestionType::Choice, '<p>2 + 2 = ?</p>', [['text' => '3', 'is_correct' => false], ['text' => '4', 'is_correct' => false]], 'answers'],
    'fill without a gap' => [QuestionType::Fill, '<p>2 + 2 = ?</p>', [['text' => '4']], 'content'],
]);

test('a new choice question starts with four options and has a single tick', function () {
    $component = questionsManager($this->lesson)->mountAction(TestAction::make(CreateAction::class)->table());
    $answers = fn (): array => $component->get('mountedActions.0.data.answers');
    $keys = array_keys($answers());
    expect($keys)->toHaveCount(4);

    foreach ([$keys[0], $keys[2]] as $key) {
        $component->callAction(TestAction::make('markCorrect')->schemaComponent("answers.{$key}.text"));
        expect(array_keys(array_filter($answers(), fn (array $answer): bool => $answer['is_correct'])))->toBe([$key]);
    }
});

test('options can be added and deleted, up to six', function () {
    $component = questionsManager($this->lesson)->mountAction(TestAction::make(CreateAction::class)->table());
    $answers = fn (): array => $component->get('mountedActions.0.data.answers');

    $component->callAction(TestAction::make('delete')->schemaComponent('answers')->arguments(['item' => array_key_first($answers())]));
    expect($answers())->toHaveCount(3);

    foreach (range(1, 3) as $ignored) {
        $component->callAction(TestAction::make('add')->schemaComponent('answers'));
    }
    expect($answers())->toHaveCount(6);
    $component->assertActionHidden(TestAction::make('add')->schemaComponent('answers'));
});

test('rows shown for the answers', function (QuestionType $type, array $answers, array $texts, array $correct) {
    $rows = collect(QuestionForm::answerRows($type, $answers));

    expect($rows->pluck('text')->all())->toBe($texts)
        ->and($rows->where('is_correct', true)->pluck('text')->all())->toBe($correct);
})->with([
    'missing options are added' => [
        QuestionType::Choice, [['text' => '3', 'is_correct' => false], ['text' => '4', 'is_correct' => true]], ['3', '4', null, null], ['4'],
    ],
    'accepted answers become options with one tick' => [
        QuestionType::Choice, accepted('1', '2', '3', '4', '5'), ['1', '2', '3', '4', '5'], ['1'],
    ],
    'wrong options are not accepted answers' => [
        QuestionType::Fill, [['text' => '3', 'is_correct' => false], ['text' => '4', 'is_correct' => true]], ['4'], ['4'],
    ],
]);

test('the list shows questions as text and says which have an image', function () {
    Question::factory()->for($this->lesson)->create(['content' => '<p>3 &lt; <strong>5</strong> ?</p><p><img src="a.png"></p>']);

    questionsManager($this->lesson)->assertSee('3 < 5 ? [Hình]');
});

test('the list shows the pictures of a question and of its options', function () {
    $disk = Storage::fake('public');
    Question::factory()->for($this->lesson)->create([
        'content' => '<p>Chọn</p><p><img src="https://example.com/tao.png"></p>',
        'answers' => [
            ['text' => 'Hình A', 'is_correct' => true, 'image' => 'questions/a.svg'],
            ['text' => 'Hình B', 'is_correct' => false, 'image' => 'https://example.com/b.png'],
        ],
    ]);

    questionsManager($this->lesson)
        ->assertSeeHtml('src="https://example.com/tao.png"')
        ->assertSeeHtml('src="'.url($disk->url('questions/a.svg')).'"')
        ->assertSeeHtml('src="https://example.com/b.png"');
});

test('a question can be edited', function () {
    $question = Question::factory()->for($this->lesson)->fill('4')->create(['content' => '<p>2 + 2 = ___</p>']);

    questionsManager($this->lesson)
        ->mountAction(TestAction::make(EditAction::class)->table($question))
        ->fillForm(['answers' => [['text' => '4'], ['text' => 'bốn']]])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect($question->refresh())
        ->correctAnswers()->toBe(['4', 'bốn'])
        ->content->toBe('<p>2 + 2 = ___</p>');
});
