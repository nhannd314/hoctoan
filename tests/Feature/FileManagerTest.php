<?php

use App\Filament\Pages\ManageFiles;
use App\Models\Course;
use App\Models\Question;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->disk = Storage::fake('public');

    foreach (['courses/bia.png', 'questions/hinh.svg', 'uploads/thua.png'] as $path) {
        $this->disk->put($path, 'x');
    }

    Course::factory()->create(['title' => 'Toán 2', 'thumbnail' => 'courses/bia.png']);
    Question::factory()->create(['answers' => [['text' => 'Hình A', 'is_correct' => true, 'image' => 'questions/hinh.svg']]]);
});

test('the page lists the files and where they are used', function () {
    $this->get('/admin/files')->assertOk();

    Livewire::test(ManageFiles::class)
        ->assertSeeInOrder(['bia.png'])
        ->assertSee(['hinh.svg', 'thua.png', 'Khóa học: Toán 2', 'Câu hỏi của bài:', 'Chưa dùng']);
});

test('students cannot open the page', function () {
    $this->actingAs(User::factory()->create())->get('/admin/files')->assertForbidden();
});

test('files are found by name and by whether they are used', function () {
    Livewire::test(ManageFiles::class)
        ->searchTable('thua')
        ->assertSee('thua.png')
        ->assertDontSee('bia.png')
        ->searchTable('')
        ->filterTable('usage', 'used')
        ->assertSee('bia.png')
        ->assertDontSee('thua.png');
});

test('only an unused file can be deleted', function () {
    Livewire::test(ManageFiles::class)
        ->assertActionHidden(TestAction::make('delete')->table('courses/bia.png'))
        ->callAction(TestAction::make('delete')->table('uploads/thua.png'));

    $this->disk->assertMissing('uploads/thua.png');
    $this->disk->assertExists('courses/bia.png');
});

test('deleting a selection keeps the files in use', function () {
    Livewire::test(ManageFiles::class)
        ->selectTableRecords(['courses/bia.png', 'questions/hinh.svg', 'uploads/thua.png'])
        ->callAction(TestAction::make('deleteSelected')->table()->bulk())
        ->assertNotified('Đã xóa 1 tệp, giữ lại 2 tệp đang dùng');

    $this->disk->assertMissing('uploads/thua.png');
    $this->disk->assertExists(['courses/bia.png', 'questions/hinh.svg']);
});

test('uploaded pictures keep a readable name and never replace a file', function () {
    Livewire::test(ManageFiles::class)
        ->callAction('upload', ['files' => [UploadedFile::fake()->image('Quả Táo.png'), UploadedFile::fake()->image('Quả Táo.png')]])
        ->assertHasNoFormErrors();

    $uploaded = array_values(preg_grep('~^uploads/qua-tao-[a-z0-9]{6}\.png$~', $this->disk->files('uploads')));

    expect($uploaded)->toHaveCount(2);
});

test('files other than PNG and JPG cannot be uploaded', function () {
    Livewire::test(ManageFiles::class)
        ->callAction('upload', ['files' => [UploadedFile::fake()->create('a.svg', 1, 'image/svg+xml')]])
        ->assertHasFormErrors(['files']);

    expect($this->disk->files('uploads'))->toBe(['uploads/thua.png']);
});
