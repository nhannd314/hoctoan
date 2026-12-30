<?php

use App\Enums\Grade;
use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

test('admin can open every user page', function () {
    $student = User::factory()->create();

    $this->get('/admin/users')->assertOk()->assertSee($student->email);
    $this->get('/admin/users/create')->assertOk();
    $this->get("/admin/users/{$student->id}/edit")->assertOk();
});

test('admin can create a user with a profile and role', function (UserRole $role) {
    Storage::fake('public');

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Bé An',
            'email' => 'an@example.com',
            'password' => 'secret1',
            'role' => $role,
            'phone' => '0912345678',
            'parent_name' => 'Nguyễn Văn A',
            'grade' => Grade::Three,
            'avatar' => UploadedFile::fake()->image('avatar.png'),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::firstWhere('email', 'an@example.com');

    expect($user)
        ->role->toBe($role)
        ->phone->toBe('0912345678')
        ->parent_name->toBe('Nguyễn Văn A')
        ->grade->toBe(Grade::Three)
        ->and(Hash::check('secret1', $user->password))->toBeTrue();
    Storage::disk('public')->assertExists($user->avatar);
})->with([[UserRole::User], [UserRole::Admin]]);

test('user form rejects invalid values', function (string $field, string $value) {
    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Bé An',
            'email' => 'an@example.com',
            'password' => 'secret1',
            'phone' => '0912345678',
            $field => $value === 'taken' ? $this->admin->email : $value,
        ])
        ->call('create')
        ->assertHasFormErrors([$field]);
})->with([
    'taken email' => ['email', 'taken'],
    'missing password' => ['password', ''],
    'short password' => ['password', '12345'],
    'malformed email' => ['email', 'abc'],
    'missing phone' => ['phone', ''],
    'invalid phone' => ['phone', 'abc'],
]);

test('admin can create several users without an email', function () {
    User::factory()->create(['email' => null]);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Bé An', 'email' => '', 'password' => 'secret1', 'phone' => '0912345678'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::firstWhere('phone', '0912345678')->email)->toBeNull();
});

test('user form rejects a phone number that another account uses', function () {
    User::factory()->create(['phone' => '0912345678']);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Bé An', 'email' => 'an@example.com', 'password' => 'secret1', 'phone' => '0912 345 678'])
        ->call('create')
        ->assertHasFormErrors(['phone' => 'unique']);
});

test('editing a user changes the role and keeps a blank password', function () {
    $student = User::factory()->create();

    Livewire::test(EditUser::class, ['record' => $student->id])
        ->assertSchemaStateSet(['password' => null])
        ->fillForm(['name' => 'Tên mới', 'role' => UserRole::Admin])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->fresh())
        ->name->toBe('Tên mới')
        ->role->toBe(UserRole::Admin)
        ->password->toBe($student->password);
});

test('admin cannot change their own role', function () {
    Livewire::test(EditUser::class, ['record' => $this->admin->id])
        ->assertFormFieldDisabled('role')
        ->set('data.role', UserRole::User->value)
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->admin->fresh()->role)->toBe(UserRole::Admin);
});

test('admin stays logged in after changing their own password', function () {
    $this->get('/admin/users')->assertOk();

    Livewire::test(EditUser::class, ['record' => $this->admin->id])
        ->fillForm(['password' => 'new-secret'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('new-secret', $this->admin->fresh()->password))->toBeTrue();
    $this->actingAs($this->admin->fresh())->get('/admin/users')->assertOk();
});

test('admin can delete other users but not themselves', function () {
    $student = User::factory()->create();
    $otherStudent = User::factory()->create();

    Livewire::test(EditUser::class, ['record' => $this->admin->id])
        ->assertActionHidden(DeleteAction::class);
    Livewire::test(EditUser::class, ['record' => $student->id])
        ->callAction(DeleteAction::class);
    Livewire::test(ListUsers::class)
        ->selectTableRecords([$this->admin->id, $otherStudent->id])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    $this->assertModelMissing($student);
    $this->assertModelMissing($otherStudent);
    $this->assertModelExists($this->admin);
});

test('users can be filtered by role and grade', function () {
    $student = User::factory()->create(['grade' => Grade::One]);
    $otherStudent = User::factory()->create(['grade' => Grade::Two]);

    Livewire::test(ListUsers::class)
        ->filterTable('role', UserRole::User->value)
        ->assertCanSeeTableRecords([$student, $otherStudent])
        ->assertCanNotSeeTableRecords([$this->admin])
        ->filterTable('grade', Grade::One->value)
        ->assertCanSeeTableRecords([$student])
        ->assertCanNotSeeTableRecords([$otherStudent]);
});
