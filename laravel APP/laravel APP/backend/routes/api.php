<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\SubmissionController;
use App\Http\Controllers\Api\CourseController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

// AI Model Webhook (Receives cheating alerts from Python backend)
Route::post('ai/alerts', [\App\Http\Controllers\Api\AlertController::class, 'storeFromAI']);
Route::post('ai/session/start', [\App\Http\Controllers\Api\AlertController::class, 'startAISession']);
Route::get('ai/session/status', [\App\Http\Controllers\Api\AlertController::class, 'checkAISession']);

// Serve exam attachments safely (publicly accessible because iframes can't send auth headers)
Route::get('attachments/{attachment}/view', [ExamController::class, 'viewAttachment']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::apiResource('exams', ExamController::class)->only(['index', 'store']);
    Route::apiResource('courses', CourseController::class)->only(['index', 'store']);
    Route::get('submissions/{id}/status', [\App\Http\Controllers\Api\AlertController::class, 'checkSubmissionStatus']);

    Route::middleware('role:doctor')->prefix('doctor')->group(function () {
        Route::get('submissions', [SubmissionController::class, 'indexForDoctor']);
        Route::get('students', [SubmissionController::class, 'studentsForDoctor']);
        Route::post('students/{student}/assign-course', [SubmissionController::class, 'assignCourse']);
        Route::post('submissions/{submission}/grade', [SubmissionController::class, 'grade']);
        
        // AI Alerts
        Route::get('alerts', [\App\Http\Controllers\Api\AlertController::class, 'indexForDoctor']);
        Route::post('alerts/{alert}/review', [\App\Http\Controllers\Api\AlertController::class, 'markAsReviewed']);
    });

    Route::middleware('role:student')->group(function () {
        Route::post('exams/{exam}/start', [SubmissionController::class, 'start']);
        Route::post('submissions/{submission}/generic-file', [SubmissionController::class, 'saveGenericFile']);
        Route::post('submissions/{submission}/answers', [SubmissionController::class, 'saveAnswer']);
        Route::post('submissions/{submission}/submit', [SubmissionController::class, 'submit']);
    });

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('stats', [AdminController::class, 'stats']);
        Route::get('users', [AdminController::class, 'users']);
    });
});
