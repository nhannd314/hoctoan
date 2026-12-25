<?php

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('home page shows a card for each published course in order', function () {
    Course::factory()->create(['title' => 'Toán lớp 2', 'position' => 2, 'description' => 'Bảng nhân 2 và 5']);
    Course::factory()->create(['title' => 'Toán lớp 1', 'position' => 1, 'thumbnail' => 'courses/one.png']);
    Course::factory()->unpublished()->create(['title' => 'Bản nháp']);

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['courses/one.png', 'Toán lớp 1', 'Toán lớp 2', 'Bảng nhân 2 và 5'])
        ->assertDontSee('Bản nháp');
});

test('home page explains when there are no courses yet', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Khóa học đang được chuẩn bị')
        ->assertDontSee('Vào học');
});
