<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearningProgressController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\PracticeAnswerController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePasswordController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [SessionController::class, 'create'])->name('login');
    Route::post('/dang-nhap', [SessionController::class, 'store'])->name('login.store');

    Route::get('/dang-ky', [RegisterController::class, 'create'])->name('register');
    Route::post('/dang-ky', [RegisterController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('register.store');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/dang-xuat', [SessionController::class, 'destroy'])->name('logout');

    Route::get('/tien-do', LearningProgressController::class)->name('progress.show');

    Route::get('/ho-so', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/ho-so', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/ho-so/mat-khau', [ProfilePasswordController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('profile.password.update');

    Route::get('/khoa-hoc/{course:slug}', [CourseController::class, 'show'])->name('courses.show');
    Route::get('/khoa-hoc/{course:slug}/bai-hoc/{lesson}', [LessonController::class, 'show'])
        ->whereNumber('lesson')
        ->scopeBindings()
        ->name('courses.lessons.show');

    Route::get('/khoa-hoc/{course:slug}/bai-hoc/{lesson}/on-tap', [PracticeController::class, 'create'])
        ->whereNumber('lesson')
        ->scopeBindings()
        ->name('courses.lessons.practice.create');
    Route::post('/khoa-hoc/{course:slug}/bai-hoc/{lesson}/on-tap/tra-loi', [PracticeAnswerController::class, 'store'])
        ->whereNumber('lesson')
        ->scopeBindings()
        ->name('courses.lessons.practice.answers.store');
    Route::get('/on-tap/{practiceAttempt}', [PracticeController::class, 'show'])
        ->whereNumber('practiceAttempt')
        ->name('practice.show');
});
