<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;

class LearningFeedback
{
    public function explanationsVisible(Exam $exam): bool
    {
        if (! $exam->isLearning()) {
            return false;
        }

        $closed = ! $exam->active || now()->gte($exam->ends_at);

        return match ($exam->explanation_release) {
            'closed' => $closed,
            'all_finished' => ($closed || ($exam->expected_participants !== null
                && $exam->attempts()->count() >= $exam->expected_participants))
                && ! $exam->attempts()->where('status', 'working')->where('deadline', '>', now())->exists(),
            default => true,
        };
    }

    public function forAttempt(Exam $exam, ExamAttempt $attempt, ?int $questionId = null): array
    {
        if (! $exam->isLearning()) {
            return [];
        }

        $showExplanation = $this->explanationsVisible($exam);
        $feedback = [];
        $answers = $attempt->answers->keyBy('question_id');
        foreach ($attempt->snapshot as $question) {
            if ($questionId !== null && $questionId !== $question['id']) {
                continue;
            }
            $answer = $answers->get($question['id']);
            if (! $answer) {
                continue;
            }
            $feedback[$question['id']] = [
                'value' => $answer->value,
                'correct' => $answer->correct,
                'points' => (int) $answer->points,
                'correct_options' => in_array($question['type'], ['choice', 'multiple', 'boolean'], true) ? $question['key'] : [],
                'correct_text' => $question['type'] === 'short' ? implode(' / ', $question['key']) : null,
                'explanation' => $showExplanation ? ($question['explanation'] ?? null) : null,
                'reference' => $showExplanation ? ($question['reference_material'] ?? null) : null,
            ];
        }

        return $feedback;
    }
}
