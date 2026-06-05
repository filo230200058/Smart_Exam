<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CheatingAlert;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    /**
     * Get alerts for doctors.
     */
    public function indexForDoctor(Request $request)
    {
        $doctor = $request->user();
        abort_unless($doctor->role->slug === 'doctor', 403);

        $alerts = CheatingAlert::with(['student:id,name,email', 'exam:id,title,course_id'])
            ->whereHas('exam', function($q) use ($doctor) {
                $q->where('doctor_id', $doctor->id);
            })
            ->latest()
            ->get();

        return response()->json(['data' => $alerts]);
    }

    /**
     * Mark an alert as reviewed.
     */
    public function markAsReviewed(Request $request, CheatingAlert $alert)
    {
        $doctor = $request->user();
        abort_unless($doctor->role->slug === 'doctor', 403);
        
        $exam = $alert->exam;
        abort_unless($exam->doctor_id === $doctor->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:flagged,false_alarm'],
        ]);

        $alert->update([
            'is_reviewed' => true,
            'status' => $validated['status'],
        ]);

        // If the status is false_alarm, we force the student's active alert count to be at most 2
        if ($validated['status'] === 'false_alarm') {
            // Count remaining active alerts (pending or flagged)
            $activeAlerts = CheatingAlert::where('student_id', $alert->student_id)
                ->where('exam_id', $alert->exam_id)
                ->whereIn('status', ['pending', 'flagged'])
                ->orderBy('created_at', 'asc')
                ->get();

            // If the active count is >= 3, we dismiss the oldest active alerts until we have exactly 2 active alerts left!
            if ($activeAlerts->count() >= 3) {
                $toDismissCount = $activeAlerts->count() - 2;
                for ($i = 0; $i < $toDismissCount; $i++) {
                    $activeAlerts[$i]->update(['status' => 'false_alarm', 'is_reviewed' => true]);
                }
            }

            // Now reopen the student's submission unconditionally
            $submission = \App\Models\Submission::where('student_id', $alert->student_id)
                ->where('exam_id', $alert->exam_id)
                ->first();

            if ($submission) {
                $submission->update([
                    'status' => 'in_progress',
                    'submitted_at' => null,
                ]);
            }
        }

        return response()->json([
            'message' => 'Alert reviewed successfully', 
            'alert' => $alert->load(['student', 'exam'])
        ]);
    }

    public function storeFromAI(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
            'exam_id' => 'required|exists:exams,id',
            'violation_type' => 'required|string',
            'confidence_score' => 'required|numeric|min:0|max:100',
            'screenshot' => 'nullable|image|max:5120', // Accept image file up to 5MB
        ]);

        if ($request->hasFile('screenshot')) {
            $path = $request->file('screenshot')->store('alerts', 'public');
            $validated['screenshot_url'] = \Illuminate\Support\Facades\Storage::url($path);
        }

        unset($validated['screenshot']);

        $alert = CheatingAlert::create($validated);

        // Check if active alerts count reached 3
        $count = CheatingAlert::where('student_id', $validated['student_id'])
            ->where('exam_id', $validated['exam_id'])
            ->whereIn('status', ['pending', 'flagged'])
            ->count();

        if ($count >= 3) {
            $submission = \App\Models\Submission::where('student_id', $validated['student_id'])
                ->where('exam_id', $validated['exam_id'])
                ->first();
            if ($submission && $submission->status !== 'submitted') {
                $submission->update(['status' => 'submitted', 'submitted_at' => now()]);
            }
        }

        return response()->json(['message' => 'Alert logged successfully', 'alert' => $alert, 'count' => $count], 201);
    }

    /**
     * Register that AI has started for a session.
     */
    public function startAISession(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
            'exam_id' => 'required|exists:exams,id',
        ]);

        $key = "ai_running_{$validated['student_id']}_{$validated['exam_id']}";
        \Illuminate\Support\Facades\Cache::put($key, true, now()->addHours(2));

        return response()->json(['message' => 'AI session registered successfully']);
    }

    /**
     * Check if AI is running for a session.
     */
    public function checkAISession(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
            'exam_id' => 'required|exists:exams,id',
        ]);

        $key = "ai_running_{$validated['student_id']}_{$validated['exam_id']}";
        $running = \Illuminate\Support\Facades\Cache::has($key);

        return response()->json(['running' => $running]);
    }

    /**
     * Check submission status for a student.
     */
    public function checkSubmissionStatus($id)
    {
        $submission = \App\Models\Submission::find($id);
        if (!$submission) {
            return response()->json(['message' => 'Not found'], 404);
        }
        return response()->json(['status' => $submission->status]);
    }
}
