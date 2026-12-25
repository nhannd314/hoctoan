<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    /**
     * Seed a sample course with its units and lessons.
     */
    public function run(): void
    {
        $course = Course::create([
            'title' => 'Toán lớp 1',
            'slug' => 'toan-lop-1',
            'description' => 'Làm quen với các số, phép cộng, phép trừ và hình học cơ bản.',
            'position' => 1,
            'is_published' => true,
        ]);

        $lessonTitlesByUnit = [
            'Các số từ 0 đến 10' => ['Các số 0, 1, 2, 3, 4, 5', 'Các số 6, 7, 8, 9, 10', 'So sánh các số'],
            'Phép cộng, phép trừ trong phạm vi 10' => ['Phép cộng trong phạm vi 10', 'Phép trừ trong phạm vi 10', 'Luyện tập chung'],
            'Hình học cơ bản' => ['Hình vuông, hình tròn, hình tam giác', 'Khối lập phương, khối hộp chữ nhật'],
        ];

        foreach (array_keys($lessonTitlesByUnit) as $unitIndex => $unitTitle) {
            $unit = $course->units()->create([
                'title' => $unitTitle,
                'position' => $unitIndex + 1,
            ]);

            foreach ($lessonTitlesByUnit[$unitTitle] as $lessonIndex => $lessonTitle) {
                $unit->lessons()->create([
                    'title' => $lessonTitle,
                    'position' => $lessonIndex + 1,
                    'is_published' => true,
                ]);
            }
        }
    }
}
