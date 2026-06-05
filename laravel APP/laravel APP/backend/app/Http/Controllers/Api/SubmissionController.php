<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Submission;
use App\Models\SubmissionAnswer;
use App\Services\GradingService;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function start(Exam $exam, Request $request)
    {
        $now = now();
        if ($now < $exam->start_time || $now > $exam->end_time) {
            return response()->json(['message' => 'This exam is not currently active.'], 403);
        }
        
        $submission = Submission::firstOrCreate(
            ['exam_id' => $exam->id, 'student_id' => $request->user()->id],
            ['status' => 'in_progress', 'started_at' => now()]
        );

        if ($submission->status === 'submitted') {
            return response()->json(['message' => 'You have already submitted this exam and cannot enter again.'], 403);
        }

        return response()->json([
            'submission' => $submission->load('answers'),
            'exam' => new \App\Http\Resources\ExamResource($exam->load('attachments', 'questions', 'course', 'doctor'))
        ]);
    }

    public function saveGenericFile(Request $request, Submission $submission)
    {
        abort_unless($submission->student_id === $request->user()->id, 403);
        abort_if($submission->status === 'submitted', 403);

        $validated = $request->validate([
            'generic_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg,zip,rar', 'max:51200'],
            'generic_text' => ['nullable', 'string'],
        ]);

        if ($request->hasFile('generic_file')) {
            $path = $request->file('generic_file')->store('submission-files/generic', 'public');
            $submission->update(['generic_file_path' => $path]);
        }
        
        if ($request->has('generic_text')) {
            $submission->update(['generic_answer_text' => $validated['generic_text']]);
        }

        return response()->json(['message' => 'Answer saved successfully', 'path' => $path ?? null]);
    }

    public function saveAnswer(Request $request, Submission $submission)
    {
        abort_unless($submission->student_id === $request->user()->id, 403);
        abort_if($submission->status === 'submitted', 403);

        $validated = $request->validate([
            'question_id' => ['required', 'exists:questions,id'],
            'answer_text' => ['nullable', 'string'],
            'selected_option_id' => ['nullable', 'exists:options,id'],
            'uploaded_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg', 'max:10240'],
        ]);

        if ($request->hasFile('uploaded_file')) {
            $validated['uploaded_file'] = $request->file('uploaded_file')->store('submission-files', 'public');
        }

        $answer = SubmissionAnswer::updateOrCreate(
            ['submission_id' => $submission->id, 'question_id' => $validated['question_id']],
            $validated
        );

        return response()->json(['answer' => $answer]);
    }

    public function submit(Request $request, Submission $submission, GradingService $gradingService)
    {
        abort_unless($submission->student_id === $request->user()->id, 403);
        if ($submission->submitted_at) {
            return response()->json(['message' => 'Already submitted.'], 422);
        }

        $submission->update(['submitted_at' => now(), 'status' => 'submitted']);
        $grade = $gradingService->gradeSubmission($submission);

        return response()->json(['message' => 'Exam submitted successfully']);
    }

    public function indexForDoctor(Request $request)
    {
        $doctor = $request->user();
        abort_unless($doctor->role->slug === 'doctor', 403);

        // Submissions for exams created by this doctor
        $submissions = Submission::with(['student', 'grade', 'exam' => function($q) {
            $q->select('id', 'title', 'total_marks');
        }])
        ->whereHas('exam', function($q) use ($doctor) {
            $q->where('doctor_id', $doctor->id);
        })
        ->latest()
        ->get();

        return response()->json(['data' => $submissions]);
    }

    public function grade(Request $request, Submission $submission)
    {
        $doctor = $request->user();
        abort_unless($doctor->role->slug === 'doctor', 403);
        
        // Ensure this doctor owns the exam
        $exam = $submission->exam;
        abort_unless($exam->doctor_id === $doctor->id, 403);

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:' . $exam->total_marks],
        ]);

        $submission->update([
            'status' => 'graded',
        ]);

        $maxScore = $exam->total_marks;
        $percentage = $maxScore > 0 ? ($validated['score'] / $maxScore) * 100 : 0;
        $letter = $percentage >= 90 ? 'A' : ($percentage >= 80 ? 'B' : ($percentage >= 70 ? 'C' : ($percentage >= 60 ? 'D' : 'F')));

        \App\Models\Grade::updateOrCreate(
            ['submission_id' => $submission->id],
            [
                'score' => $validated['score'],
                'max_score' => $maxScore,
                'percentage' => round($percentage, 2),
                'letter_grade' => $letter,
            ]
        );

        $submission->load(['student', 'grade']);

        return response()->json(['message' => 'Grade saved successfully', 'submission' => $submission]);
    }

    public function studentsForDoctor(Request $request)
    {
        $doctor = $request->user();
        abort_unless($doctor->role->slug === 'doctor', 403);

        // Get departments of courses taught by this doctor
        $departmentIds = \App\Models\Course::where('doctor_id', $doctor->id)->pluck('department_id')->unique()->toArray();
        
        // Query students
        $studentsQuery = \App\Models\User::whereHas('role', function($q) {
            $q->where('slug', 'student');
        });

        // Filter by the doctor's departments if they have courses
        if (!empty($departmentIds)) {
            $studentsQuery->whereIn('department_id', $departmentIds);
        }

        $students = $studentsQuery->with([
            'department',
            'submissions' => function($q) use ($doctor) {
                $q->whereHas('exam', function($eq) use ($doctor) {
                    $eq->where('doctor_id', $doctor->id);
                })->with(['grade', 'exam.course']);
            }
        ])->get();

        $data = $students->map(function($student) {
            $submissions = $student->submissions;
            $gradedSubmissions = $submissions->filter(fn($sub) => $sub->status === 'graded' && $sub->grade);
            
            $avgScore = 0;
            if ($gradedSubmissions->isNotEmpty()) {
                $avgScore = $gradedSubmissions->avg('grade.percentage');
            }

            $courses = $submissions->map(fn($sub) => $sub->exam->course->code ?? null)->filter()->unique()->implode(', ');
            if (empty($courses)) {
                $courses = $student->department->name ?? 'General';
            }

            return [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'course' => $courses,
                'avg' => round($avgScore, 1),
                'submissions' => $submissions // Return raw submissions for Performance Modal
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function assignCourse(Request $request, \App\Models\User $student)
    {
        $doctor = $request->user();
        abort_unless($doctor->role->slug === 'doctor', 403);

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
        ]);

        $course = \App\Models\Course::findOrFail($validated['course_id']);

        $student->update([
            'department_id' => $course->department_id,
        ]);

        return response()->json([
            'message' => 'Course assigned successfully',
            'student' => $student
        ]);
    }
}
