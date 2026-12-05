<?php

namespace App\Http\Controllers;

use App\Readings\ReadingLibrary;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReadingController extends Controller
{
    public function index(Request $request, ReadingLibrary $library): View
    {
        $recent = $request->user()->discussions()->with('turns')->latest()->take(8)->get();

        return view('courses.index', [
            'courses' => $library->courses(),
            'recent' => $recent,
        ]);
    }

    /** One course: its readings by week. */
    public function course(string $course, ReadingLibrary $library): View
    {
        return view('courses.show', ['course' => $library->courses()->get($course) ?? abort(404)]);
    }

    /** The chat setup page for one reading: part, level and answers. */
    public function show(string $slug, ReadingLibrary $library): View
    {
        $reading = $library->find($slug);
        abort_unless($reading && $reading->isAvailable() && ! $reading->hidden, 404);

        return view('readings.show', [
            'reading' => $reading,
            'course' => $library->courses()->get($reading->course),
        ]);
    }
}
