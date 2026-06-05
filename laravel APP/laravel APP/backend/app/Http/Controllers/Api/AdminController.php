<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Course;
use App\Models\Department;
use App\Models\Exam;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function stats()
    {
        return response()->json([
            'users' => User::count(),
            'students' => User::whereHas('role', fn ($q) => $q->where('slug', 'student'))->count(),
            'doctors' => User::whereHas('role', fn ($q) => $q->where('slug', 'doctor'))->count(),
            'departments' => Department::count(),
            'courses' => Course::count(),
            'exams' => Exam::count(),
            'submissions' => Submission::count(),
        ]);
    }

    public function users(Request $request)
    {
        $query = User::query()->with(['role', 'department']);
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->string('search').'%')
                    ->orWhere('email', 'like', '%'.$request->string('search').'%');
            });
        }

        return UserResource::collection($query->paginate(10));
    }
}
