<?php

use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\Courses\RelationManagers\UnitsRelationManager;
use App\Filament\Resources\Lessons\Pages\CreateLesson;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\Lessons\Pages\ListLessons;
use App\Filament\Resources\Units\Pages\CreateUnit;
use App\Filament\Resources\Units\Pages\EditUnit;
use App\Filament\Resources\Units\Pages\ListUnits;
use App\Filament\Resources\Units\RelationManagers\LessonsRelationManager;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('admin can open every content page', function () {
    $lesson = Lesson::factory()->create();

    foreach (['courses' => $lesson->unit->course, 'units' => $lesson->unit, 'lessons' => $lesson] as $path => $record) {
        $this->get("/admin/{$path}")->assertOk()->assertSee($record->title);
        $this->get("/admin/{$path}/create")->assertOk();
        $this->get("/admin/{$path}/{$record->id}/edit")->assertOk();
    }
});

test('course is created with a generated slug, a thumbnail and the next position', function () {
    Storage::fake('public');
    Course::factory()->create(['position' => 4]);

    Livewire::test(CreateCourse::class)
        ->fillForm(['title' => 'Toán đố lớp 2'])
        ->assertSchemaStateSet(['slug' => 'toan-do-lop-2'])
        ->fillForm([
            'thumbnail' => UploadedFile::fake()->image('cover.png'),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $course = Course::firstWhere('slug', 'toan-do-lop-2');

    expect($course)
        ->position->toBe(5)
        ->is_published->toBeFalse();
    Storage::disk('public')->assertExists($course->thumbnail);
});

test('course slug must be unique and url safe', function (string $slug) {
    Course::factory()->create(['slug' => 'toan-lop-1']);

    Livewire::test(CreateCourse::class)
        ->fillForm(['title' => 'Toán', 'slug' => $slug])
        ->call('create')
        ->assertHasFormErrors(['slug']);
})->with(['duplicate' => 'toan-lop-1', 'unsafe' => 'toán lớp/1']);

test('editing a course title keeps its slug', function () {
    $course = Course::factory()->create(['title' => 'Toan', 'slug' => 'toan']);

    Livewire::test(EditCourse::class, ['record' => $course->id])
        ->fillForm(['title' => 'Toan moi'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($course->fresh())->title->toBe('Toan moi')->slug->toBe('toan');
});

test('unit is added to the end of the course being edited', function () {
    $course = Course::factory()->create();
    Unit::factory()->for($course)->create(['position' => 1]);
    Unit::factory()->create(['position' => 9]);

    Livewire::test(UnitsRelationManager::class, ['ownerRecord' => $course, 'pageClass' => EditCourse::class])
        ->callAction(TestAction::make(CreateAction::class)->table(), ['title' => 'Phép cộng'])
        ->assertHasNoFormErrors();

    expect(Unit::firstWhere('title', 'Phép cộng'))
        ->course_id->toBe($course->id)
        ->position->toBe(2);
});

test('lesson is added to the end of the unit being edited', function () {
    $unit = Unit::factory()->create();
    Lesson::factory()->for($unit)->create(['position' => 1]);

    Livewire::test(LessonsRelationManager::class, ['ownerRecord' => $unit, 'pageClass' => EditUnit::class])
        ->callAction(TestAction::make(CreateAction::class)->table(), ['title' => 'Bài mới'])
        ->assertHasNoFormErrors();

    expect(Lesson::firstWhere('title', 'Bài mới'))
        ->unit_id->toBe($unit->id)
        ->position->toBe(2);
});

test('lessons can be reordered within a unit', function () {
    $unit = Unit::factory()->create();
    $first = Lesson::factory()->for($unit)->create(['position' => 1]);
    $second = Lesson::factory()->for($unit)->create(['position' => 2]);

    Livewire::test(LessonsRelationManager::class, ['ownerRecord' => $unit, 'pageClass' => EditUnit::class])
        ->call('toggleTableReordering')
        ->call('reorderTable', [$second->id, $first->id]);

    expect($unit->lessons()->pluck('id')->all())->toBe([$second->id, $first->id]);
});

test('unit and lesson can be created from their own pages', function () {
    $course = Course::factory()->create();

    Livewire::test(CreateUnit::class)
        ->fillForm(['course_id' => $course->id, 'title' => 'Hình học'])
        ->call('create')
        ->assertHasNoFormErrors();

    $unit = Unit::firstWhere('title', 'Hình học');

    Livewire::test(CreateLesson::class)
        ->fillForm(['unit_id' => $unit->id, 'title' => 'Hình tròn', 'content' => '<p>Nội dung</p>'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Lesson::firstWhere('title', 'Hình tròn'))
        ->unit_id->toBe($unit->id)
        ->content->toBe('<p>Nội dung</p>');
});

test('lesson cannot be saved without a title', function () {
    $lesson = Lesson::factory()->create();

    Livewire::test(EditLesson::class, ['record' => $lesson->id])
        ->fillForm(['title' => ''])
        ->call('save')
        ->assertHasFormErrors(['title' => 'required']);
});

test('content lists can be filtered', function () {
    $lesson = Lesson::factory()->for(Unit::factory()->for(Course::factory()))->create();
    $other = Lesson::factory()->for(Unit::factory()->for(Course::factory()->unpublished()))->create();
    $course = $lesson->unit->course;

    Livewire::test(ListCourses::class)
        ->filterTable('is_published', true)
        ->assertCanSeeTableRecords([$course])
        ->assertCanNotSeeTableRecords([$other->unit->course]);
    Livewire::test(ListUnits::class)
        ->filterTable('course', $course->id)
        ->assertCanSeeTableRecords([$lesson->unit])
        ->assertCanNotSeeTableRecords([$other->unit]);
    Livewire::test(ListLessons::class)
        ->filterTable('course', $course->id)
        ->assertCanSeeTableRecords([$lesson])
        ->assertCanNotSeeTableRecords([$other]);
});
