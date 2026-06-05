<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\Submission;

class GradingService
{
    public function gradeSubmission(Submission $submission): Grade
    {
        $submission->load('answers.question.options');

        $score = 0.0;
        $maxScore = 0.0;

        foreach ($submission->answers as $answer) {
            $question = $answer->question;
            $maxScore += (float) $question->marks;

            if (in_array($question->type, ['mcq', 'true_false'], true)) {
                $correctOption = $question->options->firstWhere('is_correct', true);
                $isCorrect = $correctOption && $answer->selected_option_id === $correctOption->id;
                $awarded = $isCorrect ? (float) $question->marks : 0.0;
                $answer->update(['awarded_marks' => $awarded]);
                $score += $awarded;
            } elseif (! is_null($answer->awarded_marks)) {
                $score += (float) $answer->awarded_marks;
            }
        }

        $percentage = $maxScore > 0 ? ($score / $maxScore) * 100 : 0;
        $letter = $percentage >= 90 ? 'A' : ($percentage >= 80 ? 'B' : ($percentage >= 70 ? 'C' : ($percentage >= 60 ? 'D' : 'F')));

        return Grade::updateOrCreate(
            ['submission_id' => $submission->id],
            [
                'score' => $score,
                'max_score' => $maxScore,
                'percentage' => round($percentage, 2),
                'letter_grade' => $letter,
            ]
        );
    }
}
