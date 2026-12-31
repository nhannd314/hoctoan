<?php

use App\Enums\UserRole;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin can log in to the admin panel', function () {
    $admin = User::factory()->admin()->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $admin->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($admin);
    $this->get('/admin')->assertOk();
});

test('regular user cannot log in to the admin panel', function () {
    $user = User::factory()->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

test('authenticated regular user is forbidden from the admin panel', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

test('role defaults to user and cannot be mass assigned', function () {
    $user = User::create([
        'name' => 'Student',
        'email' => 'student@example.com',
        'password' => 'password',
        'role' => 'admin',
    ]);

    expect($user->fresh()->role)->toBe(UserRole::User);
});

test('admin panel menu links to the home page', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertSee('href="'.route('home').'"', false)
        ->assertSee('Trang chủ');
});
