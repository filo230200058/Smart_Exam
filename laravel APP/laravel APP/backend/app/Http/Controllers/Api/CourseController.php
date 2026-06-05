<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // For doctors, perhaps show all courses or their own courses. 
        // For now, let's just return all courses since it's a simple setup.
        return response()->json(['data' => Course::all()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:courses',
        ]);

        $course = Course::create([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'doctor_id' => $request->user()->id,
        ]);

        return response()->json(['data' => $course], 201);
    }
}
