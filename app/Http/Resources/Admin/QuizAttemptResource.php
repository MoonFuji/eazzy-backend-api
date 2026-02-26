<?php
namespace App\Http\Resources\Admin;

use App\Http\Resources\QuizQuestionResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuizAttemptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $passed = null;
        if ($this->status === 'graded' && $this->quiz) {
            $passed = $this->score >= $this->quiz->passing_score;
        }

        return [
            'id'           => $this->id,
            'quiz_id'      => $this->quiz_id,
            'student_id'   => $this->student_id,
            'status'       => $this->status,
            'score'        => $this->score,
            'passed'       => $passed,
            'started_at'   => $this->started_at?->toIso8601String(),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'duration_sec' => $this->started_at && $this->submitted_at
                ? $this->submitted_at->diffInSeconds($this->started_at)
                : null,
            'created_at'   => $this->created_at->toIso8601String(),
            'updated_at'   => $this->updated_at->toIso8601String(),

            // Relations (when loaded)
            'student'      => $this->whenLoaded('student', fn() => [
                'id'        => $this->student->id,
                'full_name' => $this->student->full_name,
                'email'     => $this->student->email,
            ]),
            'quiz'         => $this->whenLoaded('quiz', fn() => [
                'id'            => $this->quiz->id,
                'title'         => $this->quiz->title,
                'passing_score' => $this->quiz->passing_score,
                'lesson'        => $this->quiz->relationLoaded('lesson') ? [
                    'id'     => $this->quiz->lesson->id,
                    'title'  => $this->quiz->lesson->title,
                    'module' => $this->quiz->lesson->relationLoaded('module') ? [
                        'id'    => $this->quiz->lesson->module->id,
                        'title' => $this->quiz->lesson->module->title,
                    ] : null,
                ] : null,
                'questions'     => $this->quiz->relationLoaded('questions')
                    ? QuizQuestionResource::collection($this->quiz->questions)
                    : null,
            ]),
            'answers'      => $this->whenLoaded('answers', fn() => $this->answers->map(fn($answer) => [
                'id'                  => $answer->id,
                'question_id'         => $answer->question_id,
                'option_id'           => $answer->option_id,
                'selected_option_ids' => $answer->selected_option_ids,
                'question'            => $answer->relationLoaded('question') ? [
                    'id'     => $answer->question->id,
                    'prompt' => $answer->question->prompt,
                    'type'   => $answer->question->type,
                ] : null,
                'option'              => $answer->relationLoaded('option') && $answer->option ? [
                    'id'         => $answer->option->id,
                    'text'       => $answer->option->text,
                    'is_correct' => $answer->option->is_correct,
                ] : null,
            ])),
        ];
    }
}
