<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('login page shows the sign-in form and links to registration', function () {
    $this->get('/dang-nhap')
        ->assertOk()
        ->assertSee('Chào em, mình học tiếp nhé!')
        ->assertSee('name="login"', false)
        ->assertSee('href="https://zalo.me/0965991099"', false)
        ->assertSee('name="password"', false)
        ->assertSee('href="'.route('register').'"', false);
});

test('register page asks for the grade as a number and links to login', function () {
    $this->get('/dang-ky')
        ->assertOk()
        ->assertSeeInOrder(['Em học lớp mấy?', 'name="grade"', 'type="number"'], false)
        ->assertSee('name="phone"', false)
        ->assertSee('name="consent"', false)
        ->assertSee('href="'.route('login').'"', false);
});

test('auth pages keep the site header and footer', function (string $path) {
    $this->get($path)
        ->assertOk()
        ->assertSee('aria-label="Menu chính"', false)
        ->assertSee('id="chan-trang"', false);
})->with(['/dang-nhap', '/dang-ky']);

test('site header links to the login page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.route('login').'"', false);
});
