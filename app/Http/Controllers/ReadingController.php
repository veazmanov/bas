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

        return view('readings.index', [
            'weeks' => $library->byWeek(),
            'recent' => $recent,
        ]);
    }
}
