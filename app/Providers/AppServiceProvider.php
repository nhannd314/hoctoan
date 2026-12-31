<?php

namespace App\Providers;

use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('components.global-leaderboard', function (ViewInstance $view): void {
            $openLessons = Lesson::query()->published()
                ->whereHas('unit.course', fn (Builder $course): Builder => $course->published())
                ->select('id');

            $view->with('students', LessonProgress::topStudents($openLessons, 10));
        });
    }
}
