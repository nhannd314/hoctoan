<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create(['email' => 'an@example.com', 'password' => 'matkhaucu']);
});

test('guests cannot change a password', function () {
    $this->put('/ho-so/mat-khau', ['current_password' => 'matkhaucu', 'password' => 'matkhaumoi'])->assertRedirect('/dang-nhap');

    expect(Hash::check('matkhaucu', $this->user->refresh()->password))->toBeTrue();
});

test('a student can change their password and stays logged in', function () {
    $this->post('/dang-nhap', ['email' => 'an@example.com', 'password' => 'matkhaucu']);
    $this->get('/ho-so')->assertSee('Mật khẩu hiện tại');

    $this->put('/ho-so/mat-khau', ['current_password' => 'matkhaucu', 'password' => 'matkhaumoi'])
        ->assertRedirect(route('profile.edit').'#doi-mat-khau')
        ->assertCookieMissing(Auth::getRecallerName());

    expect(Hash::check('matkhaumoi', $this->user->refresh()->password))->toBeTrue();
    Auth::forgetGuards();
    $this->get('/ho-so')->assertOk()->assertSee('Đã đổi mật khẩu');
});

test('a remembered student stays remembered', function () {
    $this->actingAs($this->user)
        ->withCookie(Auth::getRecallerName(), 'x')
        ->put('/ho-so/mat-khau', ['current_password' => 'matkhaucu', 'password' => 'matkhaumoi'])
        ->assertCookie(Auth::getRecallerName());
});

test('other devices are logged out after the password changes', function () {
    $this->post('/dang-nhap', ['email' => 'an@example.com', 'password' => 'matkhaucu']);
    $this->get('/ho-so')->assertOk();

    User::find($this->user->id)->update(['password' => 'matkhaumoi']);
    Auth::forgetGuards();

    $this->get('/ho-so')->assertRedirect('/dang-nhap');
    $this->assertGuest();
});

test('invalid passwords are rejected', function (string $current, string $new, string $field, string $message) {
    $this->actingAs($this->user)->from('/ho-so')
        ->put('/ho-so/mat-khau', ['current_password' => $current, 'password' => $new])
        ->assertRedirect('/ho-so')
        ->assertSessionHasErrors([$field => $message]);

    expect(Hash::check('matkhaucu', $this->user->refresh()->password))->toBeTrue();
})->with([
    'missing current password' => ['', 'matkhaumoi', 'current_password', 'Em nhập mật khẩu hiện tại nhé'],
    'wrong current password' => ['saimatkhau', 'matkhaumoi', 'current_password', 'Mật khẩu hiện tại chưa đúng'],
    'short new password' => ['matkhaucu', '1234567', 'password', 'Mật khẩu cần ít nhất 8 ký tự'],
    'long new password' => ['matkhaucu', str_repeat('a', 73), 'password', 'Mật khẩu chỉ được dài tối đa 72 ký tự'],
    'unchanged password' => ['matkhaucu', 'matkhaucu', 'password', 'Mật khẩu mới cần khác mật khẩu hiện tại'],
]);

test('the password form is hidden until it is opened, or when it has an error', function () {
    $closed = '~aria-expanded="false"\s+aria-controls="form-doi-mat-khau"~';
    $this->actingAs($this->user);

    expect($this->get('/ho-so')->getContent())->toMatch($closed);

    $this->from('/ho-so')->put('/ho-so/mat-khau', ['current_password' => 'saimatkhau', 'password' => 'matkhaumoi']);

    expect($this->get('/ho-so')->getContent())->not->toMatch($closed);
});

test('guessing the current password is limited', function () {
    $this->actingAs($this->user);

    foreach (range(1, 10) as $attempt) {
        $this->put('/ho-so/mat-khau', ['current_password' => 'saimatkhau', 'password' => 'matkhaumoi'])->assertRedirect();
    }

    $this->put('/ho-so/mat-khau', ['current_password' => 'matkhaucu', 'password' => 'matkhaumoi'])->assertTooManyRequests();
});
