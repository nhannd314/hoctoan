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
        ->and($user->phone)->toBe('0912345678');
    $this->get('/ho-so')->assertSee('Đã lưu hồ sơ');
});

test('the parent name can be emptied', function () {
    $user = User::factory()->create(['parent_name' => 'Chị Hoa']);

    $this->actingAs($user)->put('/ho-so', profileData(['parent_name' => '']))->assertSessionHasNoErrors();

    expect($user->refresh()->parent_name)->toBeNull();
});

test('an email can be added, changed and removed', function () {
    $user = User::factory()->create(['email' => null]);
    $this->actingAs($user);

    $this->put('/ho-so', profileData(['email' => 'An@example.com']))->assertSessionHasNoErrors();
    expect($user->refresh()->email)->toBe('an@example.com');

    $this->put('/ho-so', profileData(['email' => 'moi@example.com']))->assertSessionHasNoErrors();
    expect($user->refresh()->email)->toBe('moi@example.com');

    $this->put('/ho-so', profileData(['email' => '']))->assertSessionHasNoErrors();
    expect($user->refresh()->email)->toBeNull();
});

test('an email can be kept but not taken from another account', function () {
    User::factory()->create(['email' => 'khac@example.com']);
    $user = User::factory()->create(['email' => 'an@example.com']);

    $this->actingAs($user)->put('/ho-so', profileData(['email' => 'an@example.com']))->assertSessionHasNoErrors();
    $this->put('/ho-so', profileData(['email' => 'Khac@example.com']))
        ->assertSessionHasErrors(['email' => 'Email này đã có tài khoản khác dùng']);

    expect($user->refresh()->email)->toBe('an@example.com');
});

test('a phone number can be kept but not taken from another account', function () {
    User::factory()->create(['phone' => '0987654321']);
    $user = User::factory()->create(['phone' => '0912345678']);

    $this->actingAs($user)->put('/ho-so', profileData(['phone' => '0912 345 678']))->assertSessionHasNoErrors();
    $this->put('/ho-so', profileData(['phone' => '+84 987 654 321']))
        ->assertSessionHasErrors(['phone' => 'Số điện thoại này đã có tài khoản khác dùng']);

    expect($user->refresh()->phone)->toBe('0912345678');
});

test('an account without a grade can be saved without choosing one', function () {
    $admin = User::factory()->admin()->create(['grade' => null]);

    $this->actingAs($admin)->put('/ho-so', profileData(['grade' => '']))->assertSessionHasNoErrors();

    expect($admin->refresh()->name)->toBe('Bé An')->and($admin->grade)->toBeNull();
});

test('the role and password cannot be changed from the profile', function () {
    $user = User::factory()->create();
    $password = $user->password;

    $this->actingAs($user)->put('/ho-so', profileData(['role' => 'admin', 'password' => 'matkhaumoi']));

    expect($user->refresh()->role)->toBe(UserRole::User)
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
    'malformed email' => ['email', 'abc', 'Email cần có dạng ten@vidu.com'],
    'missing phone' => ['phone', '', 'Số điện thoại chưa đúng, em xem lại nhé'],
    'phone with letters' => ['phone', 'abc12345', 'Số điện thoại chưa đúng, em xem lại nhé'],
    'avatar that is not an image' => ['avatar', fn () => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), 'Em chọn ảnh JPG, PNG hoặc WebP, nhỏ hơn 2 MB nhé'],
    'avatar that is too large' => ['avatar', fn () => UploadedFile::fake()->image('a.jpg')->size(3000), 'Em chọn ảnh JPG, PNG hoặc WebP, nhỏ hơn 2 MB nhé'],
]);
