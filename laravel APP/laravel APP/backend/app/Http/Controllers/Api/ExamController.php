<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExamResource;
use App\Models\Exam;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $query = Exam::query()->with(['course', 'doctor'])->withCount('questions');

        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->string('search').'%');
        }
        if ($request->filled('published')) {
            $query->where('is_published', $request->boolean('published'));
        }

        $user = $request->user();
        if ($user->role->slug === 'doctor') {
            $query->where('doctor_id', $user->id);
        }
        if ($user->role->slug === 'student') {
            $query->where('is_published', true);
        }

        return ExamResource::collection($query->latest()->paginate(10));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'subject' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'total_marks' => ['required', 'numeric', 'min:1'],
            'instructions' => ['nullable', 'string'],
            'randomize_questions' => ['nullable', 'in:true,false,1,0'],
            'auto_grading' => ['nullable', 'in:true,false,1,0'],
            'is_published' => ['nullable', 'in:true,false,1,0'],
            'exam_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg', 'max:20480'],
        ]);

        $validated['doctor_id'] = $request->user()->id;
        
        // Convert boolean strings to actual booleans for DB
        foreach (['randomize_questions', 'auto_grading', 'is_published'] as $boolField) {
            if (isset($validated[$boolField])) {
                $validated[$boolField] = filter_var($validated[$boolField], FILTER_VALIDATE_BOOLEAN);
            }
        }

        $questionsData = [];
        if ($request->filled('questions')) {
            $questionsData = json_decode($request->input('questions'), true) ?? [];
        }

        $exam = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $request, $questionsData) {
            $exam = Exam::create($validated);

            if ($request->hasFile('exam_file')) {
                $file = $request->file('exam_file');
                $path = $file->storeAs("exam-files/{$exam->id}", $file->getClientOriginalName(), 'public');
                
                $exam->attachments()->create([
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }

            // Save Questions
            foreach ($questionsData as $index => $q) {
                $question = $exam->questions()->create([
                    'type' => $q['type'] ?? 'mcq',
                    'question_text' => $q['text'] ?? $q['question_text'] ?? '',
                    'marks' => $q['marks'] ?? 1,
                    'position' => $index,
                    'is_required' => $q['is_required'] ?? true,
                    'instructions' => $q['instructions'] ?? null,
                ]);

                // Save Options if MCQ or True/False
                if (in_array($question->type, ['mcq', 'true_false'])) {
                    $options = $q['options'] ?? [];
                    
                    // If true_false question and no options were supplied, generate them automatically
                    if ($question->type === 'true_false' && empty($options)) {
                        $isTrueCorrect = filter_var($q['answer'] ?? '', FILTER_VALIDATE_BOOLEAN) || ($q['answer'] ?? '') === 'true';
                        $options = [
                            ['text' => 'True', 'isCorrect' => $isTrueCorrect],
                            ['text' => 'False', 'isCorrect' => !$isTrueCorrect]
                        ];
                    }

                    foreach ($options as $optIndex => $opt) {
                        $question->options()->create([
                            'option_text' => $opt['text'] ?? $opt['option_text'] ?? '',
                            'is_correct' => filter_var($opt['isCorrect'] ?? $opt['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN),
                            'position' => $optIndex,
                        ]);
                    }
                }
            }

            return $exam;
        });

        return new ExamResource($exam->load(['course', 'doctor', 'attachments', 'questions.options']));
    }

    public function viewAttachment(\App\Models\ExamAttachment $attachment)
    {
        $path = storage_path('app/public/' . $attachment->file_path);
        
        if (!file_exists($path)) {
            abort(404, 'File not found');
        }

        return response()->file($path, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'inline; filename="' . $attachment->file_name . '"',
            'X-Frame-Options' => 'ALLOWALL',
            'Access-Control-Allow-Origin' => '*'
        ]);
    }
}
