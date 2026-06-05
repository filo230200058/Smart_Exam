<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'subject' => $this->subject,
            'duration_minutes' => $this->duration_minutes,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'total_marks' => $this->total_marks,
            'is_published' => $this->is_published,
            'randomize_questions' => $this->randomize_questions,
            'auto_grading' => $this->auto_grading,
            'course' => $this->course?->only(['id', 'name', 'code']),
            'doctor' => $this->doctor?->only(['id', 'name']),
            'questions_count' => $this->whenCounted('questions'),
            'attachments' => $this->whenLoaded('attachments', function () {
                return $this->attachments->map(function ($attachment) {
                    return [
                        'id' => $attachment->id,
                        'file_name' => $attachment->file_name,
                        'file_url' => \Illuminate\Support\Facades\Storage::url($attachment->file_path),
                        'file_type' => $attachment->mime_type,
                        'file_size' => $attachment->file_size,
                    ];
                });
            }),
            'questions' => $this->whenLoaded('questions', function () use ($request) {
                $isStudent = $request->user()?->role?->slug === 'student';
                return $this->questions->map(function ($question) use ($isStudent) {
                    return [
                        'id' => $question->id,
                        'type' => $question->type,
                        'question_text' => $question->question_text,
                        'instructions' => $question->instructions,
                        'marks' => (float) $question->marks,
                        'position' => $question->position,
                        'is_required' => (bool) $question->is_required,
                        'options' => $question->options->map(function ($option) use ($isStudent) {
                            $optData = [
                                'id' => $option->id,
                                'option_text' => $option->option_text,
                                'position' => $option->position,
                            ];
                            if (!$isStudent) {
                                $optData['is_correct'] = (bool) $option->is_correct;
                            }
                            return $optData;
                        }),
                    ];
                });
            }),
            'created_at' => $this->created_at,
        ];
    }
}
