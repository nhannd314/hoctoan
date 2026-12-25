<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Show the published courses.
     */
    public function __invoke(): View
    {
        $courses = Course::published()
            ->orderBy('position')
            ->get();

        return view('home', ['courses' => $courses]);
    }
}
