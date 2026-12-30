<?php

use App\Enums\Grade;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function registrationData(array $overrides = []): array
{
    return [
        'name' => 'Bé An',
        'grade' => '2',
        'email' => 'PhuHuynh@example.com',
        'phone' => '0912 345 678',
        'password' => 'matkhau8',
        'consent' => '1',
        ...$overrides,
    ];
}

test('a student can register and is logged in', function () {
    $this->post('/dang-ky', registrationData())->assertRedirect('/');

    $user = User::sole();

    expect($user->name)->toBe('Bé An')
        ->and($user->email)->toBe('phuhuynh@example.com')
        ->and($user->phone)->toBe('0912345678')
        ->and($user->grade)->toBe(Grade::Two)
        ->and(Hash::check('matkhau8', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

test('students can register without an email and log in with their phone number', function () {
    User::factory()->create(['email' => null]);

    $this->post('/dang-ky', registrationData(['email' => '']))->assertRedirect('/');

    $user = User::firstWhere('phone', '0912345678');
    expect($user->email)->toBeNull();

    $this->post('/dang-xuat');
    $this->post('/dang-nhap', ['login' => '0912345678', 'password' => 'matkhau8'])->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
});

test('registering cannot grant the admin role', function () {
    $this->post('/dang-ky', registrationData(['role' => 'admin']))->assertRedirect('/');

    expect(User::sole()->refresh()->role)->toBe(UserRole::User);
});

test('registration rejects invalid data', function (string $field, mixed $value, string $message) {
    $this->from('/dang-ky')
        ->post('/dang-ky', registrationData([$field => $value]))
        ->assertRedirect('/dang-ky')
        ->assertSessionHasErrors([$field => $message]);

    $this->assertGuest();
    $this->assertDatabaseEmpty('users');
})->with([
    'missing name' => ['name', '', 'Em điền tên của mình nhé'],
    'unknown grade' => ['grade', '6', 'Em nhập lớp từ 1 đến 5 nhé'],
    'malformed email' => ['email', 'abc', 'Email cần có dạng ten@vidu.com'],
    'email as an array' => ['email', ['a@example.com'], 'Email cần có dạng ten@vidu.com'],
    'missing phone' => ['phone', '', 'Số điện thoại chưa đúng, em xem lại nhé'],
    'phone with letters' => ['phone', 'abc12345', 'Số điện thoại chưa đúng, em xem lại nhé'],
    'phone as an array' => ['phone', ['0912345678'], 'Số điện thoại chưa đúng, em xem lại nhé'],
    'short password' => ['password', '1234567', 'Mật khẩu cần ít nhất 8 ký tự'],
    'no parental consent' => ['consent', null, 'Cần bố hoặc mẹ đánh dấu ô này'],
]);

test('registration rejects an email that already has an account', function () {
    User::factory()->create(['email' => 'phuhuynh@example.com']);

    $this->post('/dang-ky', registrationData())
        ->assertSessionHasErrors(['email' => 'Email này đã có tài khoản. Em đăng nhập nhé']);

    $this->assertDatabaseCount('users', 1);
});

test('registration rejects a phone number that already has an account', function () {
    User::factory()->create(['phone' => '0912345678']);

    $this->post('/dang-ky', registrationData(['phone' => '+84 912 345 678']))
        ->assertSessionHasErrors(['phone' => 'Số điện thoại này đã có tài khoản. Em đăng nhập nhé']);

    $this->assertDatabaseCount('users', 1);
});

test('a failed registration keeps the entered values but never the password', function () {
    $this->from('/dang-ky')
        ->followingRedirects()
        ->post('/dang-ky', registrationData(['email' => 'abc']))
        ->assertSee('Bé An')
        ->assertSee('Email cần có dạng ten@vidu.com')
        ->assertDontSee('matkhau8');
});

test('a user can log in and the session id changes', function () {
    $user = User::factory()->create(['email' => 'an@example.com']);
    $this->get('/dang-nhap');
    $sessionId = session()->getId();

    $this->post('/dang-nhap', ['login' => 'An@example.com', 'password' => 'password'])
        ->assertRedirect('/')
        ->assertCookieMissing(auth()->guard()->getRecallerName());

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($sessionId);
});

test('a user can log in with their phone number, however it is written', function (string $phone) {
    User::factory()->create();
    $user = User::factory()->create(['phone' => '0912345678']);

    $this->post('/dang-nhap', ['login' => $phone, 'password' => 'password'])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
})->with(['0912345678', '0912 345 678', '+84 912.345.678']);

test('a login without any digits never matches an account without a phone number', function () {
    User::factory()->create(['phone' => null]);

    $this->post('/dang-nhap', ['login' => '---', 'password' => 'password'])->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('remember me sets the long-lived login cookie', function () {
    $user = User::factory()->create();

    $this->post('/dang-nhap', ['login' => $user->email, 'password' => 'password', 'remember' => '1'])
        ->assertCookie(auth()->guard()->getRecallerName());
});

test('wrong password and unknown login give the same error', function (string $login) {
    User::factory()->create(['email' => 'an@example.com', 'phone' => '0912345678']);

    $this->post('/dang-nhap', ['login' => $login, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['login' => 'Email, số điện thoại hoặc mật khẩu chưa đúng']);

    $this->assertGuest();
})->with(['an@example.com', 'khong-co@example.com', '0912345678', '0987654321']);

test('login is blocked for a minute after five failed attempts', function () {
    $this->freezeTime();
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/dang-nhap', ['login' => $user->email, 'password' => 'wrong-password']);
    }

    $this->post('/dang-nhap', ['login' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['login' => 'Em thử nhiều lần quá. Em đợi 60 giây rồi thử lại nhé']);
    $this->assertGuest();

    $this->travel(61)->seconds();
    $this->post('/dang-nhap', ['login' => $user->email, 'password' => 'password'])->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
});

test('a user can log out', function () {
    $this->actingAs(User::factory()->create())
        ->post('/dang-xuat')
        ->assertRedirect('/');

    $this->assertGuest();
});

test('logged-in users are sent home from the login and register pages', function (string $path) {
    $this->actingAs(User::factory()->create())
        ->get($path)
        ->assertRedirect('/');
})->with(['/dang-nhap', '/dang-ky']);

test('header shows an account menu with a logout button once logged in', function () {
    $this->get('/')->assertDontSee('Đăng xuất');

    $this->actingAs(User::factory()->create(['name' => 'Bé An']))
        ->get('/')
        ->assertSee('aria-label="Tài khoản của Bé An"', false)
        ->assertSee('action="'.route('logout').'"', false)
        ->assertDontSee('href="'.route('login').'"', false);
});

test('account menu shows the uploaded avatar, or the first letter of the given name', function () {
    $user = User::factory()->create(['name' => 'Nguyễn Minh Ánh', 'avatar' => null]);

    $this->actingAs($user)->get('/')->assertSeeText('Á')->assertDontSee('avatars/an.png');

    $user->update(['avatar' => 'avatars/an.png']);

    $this->get('/')->assertSee('avatars/an.png');
});
