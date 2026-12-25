<?php

use App\Enums\Grade;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
});

function profileData(array $overrides = []): array
{
    return [
        'name' => 'Bé An',
        'grade' => '4',
        'parent_name' => 'Chị Hoa',
        'phone' => '0912 345 678',
        'remove_avatar' => '0',
        ...$overrides,
    ];
}

test('guests are sent to the login page', function () {
    $this->get('/ho-so')->assertRedirect('/dang-nhap');
    $this->put('/ho-so', profileData())->assertRedirect('/dang-nhap');
});

test('the account menu links to the profile page, which shows the current details', function () {
    $user = User::factory()->create(['name' => 'Minh An', 'phone' => '0987654321']);

    $this->actingAs($user)->get('/')->assertSee(route('profile.edit'))->assertSee('Sửa hồ sơ');
    $this->get('/ho-so')->assertOk()->assertSee('Minh An')->assertSee('0987654321')->assertSee($user->email);
});

test('a student can change their profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put('/ho-so', profileData())->assertRedirect('/ho-so');

    expect($user->refresh()->name)->toBe('Bé An')
        ->and($user->grade)->toBe(Grade::Four)
        ->and($user->parent_name)->toBe('Chị Hoa')
        ->and($user->phone)->toBe('0912 345 678');
    $this->get('/ho-so')->assertSee('Đã lưu hồ sơ');
});

test('optional details can be emptied', function () {
    $user = User::factory()->create(['phone' => '0987654321', 'parent_name' => 'Chị Hoa']);

    $this->actingAs($user)->put('/ho-so', profileData(['phone' => '', 'parent_name' => '']))->assertSessionHasNoErrors();

    expect($user->refresh()->phone)->toBeNull()->and($user->parent_name)->toBeNull();
});

test('an account without a grade can be saved without choosing one', function () {
    $admin = User::factory()->admin()->create(['grade' => null]);

    $this->actingAs($admin)->put('/ho-so', profileData(['grade' => '']))->assertSessionHasNoErrors();

    expect($admin->refresh()->name)->toBe('Bé An')->and($admin->grade)->toBeNull();
});

test('the role, email and password cannot be changed from the profile', function () {
    $user = User::factory()->create(['email' => 'an@example.com']);
    $password = $user->password;

    $this->actingAs($user)->put('/ho-so', profileData(['role' => 'admin', 'email' => 'khac@example.com', 'password' => 'matkhaumoi']));

    expect($user->refresh()->role)->toBe(UserRole::User)
        ->and($user->email)->toBe('an@example.com')
        ->and($user->password)->toBe($password);
});

test('a new avatar replaces the old file', function () {
    Storage::disk('public')->put('avatars/cu.jpg', 'cu');
    $user = User::factory()->create(['avatar' => 'avatars/cu.jpg']);

    $this->actingAs($user)->put('/ho-so', profileData(['avatar' => UploadedFile::fake()->image('moi.jpg')]))->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing('avatars/cu.jpg');
    Storage::disk('public')->assertExists($user->refresh()->avatar);
});

test('the avatar is kept unless it is removed', function () {
    Storage::disk('public')->put('avatars/cu.jpg', 'cu');
    $user = User::factory()->create(['avatar' => 'avatars/cu.jpg']);

    $this->actingAs($user)->put('/ho-so', profileData());
    expect($user->refresh()->avatar)->toBe('avatars/cu.jpg');
    Storage::disk('public')->assertExists('avatars/cu.jpg');

    $this->put('/ho-so', profileData(['remove_avatar' => '1']));
    expect($user->refresh()->avatar)->toBeNull();
    Storage::disk('public')->assertMissing('avatars/cu.jpg');
});

test('invalid details are rejected', function (string $field, mixed $value, string $message) {
    $user = User::factory()->create(['name' => 'Minh An']);

    $this->actingAs($user)->from('/ho-so')
        ->put('/ho-so', profileData([$field => value($value)]))
        ->assertRedirect('/ho-so')
        ->assertSessionHasErrors([$field => $message]);

    expect($user->refresh()->name)->toBe('Minh An');
})->with([
    'missing name' => ['name', '', 'Em điền tên của mình nhé'],
    'unknown grade' => ['grade', '6', 'Em nhập lớp từ 1 đến 5 nhé'],
    'missing grade' => ['grade', '', 'Em nhập lớp từ 1 đến 5 nhé'],
    'phone with letters' => ['phone', 'abc12345', 'Số điện thoại chưa đúng, em xem lại nhé'],
    'avatar that is not an image' => ['avatar', fn () => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), 'Em chọn ảnh JPG, PNG hoặc WebP, nhỏ hơn 2 MB nhé'],
    'avatar that is too large' => ['avatar', fn () => UploadedFile::fake()->image('a.jpg')->size(3000), 'Em chọn ảnh JPG, PNG hoặc WebP, nhỏ hơn 2 MB nhé'],
]);
