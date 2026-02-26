<?php
namespace App\Http\Controllers;

use App\Http\Resources\QuizAttemptResource;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function startAttempt(Request $request, Quiz $quiz): JsonResponse
    {
        $student = $request->user();

        // Check if student is enrolled in the module
        $enrollment = Enrollment::where('user_id', $student->id)
            ->where('module_id', $quiz->lesson->module_id)
            ->where('status', 'active')
            ->first();

        if (! $enrollment) {
            return response()->json(['message' => 'Not enrolled in this module'], 403);
        }

        // Check for active attempt
        $activeAttempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->first();

        if ($activeAttempt) {
            return response()->json(['message' => 'Attempt already in progress'], 409);
        }

        $attempt = QuizAttempt::create([
            'quiz_id'    => $quiz->id,
            'student_id' => $student->id,
            'status'     => QuizAttempt::STATUS_IN_PROGRESS,
            'started_at' => now(),
        ]);

        $quiz->load(['questions.options']);

        return response()->json([
            'attempt' => new QuizAttemptResource($attempt),
            'quiz'    => $quiz,
        ], 201);
    }

    public function submitAnswer(Request $request, Quiz $quiz, $attemptId): JsonResponse
    {
        $attempt = QuizAttempt::findOrFail($attemptId);

        if ($attempt->student_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($attempt->status !== QuizAttempt::STATUS_IN_PROGRESS) {
            return response()->json(['message' => 'Attempt is not in progress'], 422);
        }

        $validated = $request->validate([
            'question_id'           => 'required|integer|exists:quiz_questions,id',
            'option_id'             => 'nullable|integer|exists:quiz_options,id',
            'selected_option_ids'   => 'nullable|array',
            'selected_option_ids.*' => 'integer|exists:quiz_options,id',
        ]);

        QuizAnswer::updateOrCreate(
            [
                'attempt_id'  => $attempt->id,
                'question_id' => $validated['question_id'],
            ],
            [
                'option_id'           => $validated['option_id'] ?? null,
                'selected_option_ids' => $validated['selected_option_ids'] ?? null,
            ]
        );

        return response()->json(['message' => 'Answer recorded']);
    }

    public function completeAttempt(Request $request, Quiz $quiz, $attemptId): JsonResponse
    {
        $attempt = QuizAttempt::findOrFail($attemptId);

        if ($attempt->student_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($attempt->status !== QuizAttempt::STATUS_IN_PROGRESS) {
            return response()->json(['message' => 'Attempt is not in progress'], 422);
        }

        $attempt->update([
            'status'       => QuizAttempt::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        // Calculate score
        $score = $this->calculateScore($attempt);
        $attempt->update([
            'score'  => $score,
            'status' => QuizAttempt::STATUS_GRADED,
        ]);

        return response()->json([
            'attempt' => new QuizAttemptResource($attempt),
            'score'   => $score,
            'passed'  => $score >= $attempt->quiz->passing_score,
        ]);
    }

    public function history(Request $request, Quiz $quiz)
    {
        $student = $request->user();

        $attempts = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->where('status', QuizAttempt::STATUS_GRADED)
            ->orderByDesc('submitted_at')
            ->get();

        return response()->json(['attempts' => QuizAttemptResource::collection($attempts)]);
    }

    private function calculateScore(QuizAttempt $attempt): float
    {
        $quiz    = $attempt->quiz;
        $answers = $attempt->answers()->with(['question.options'])->get();

        if ($answers->isEmpty()) {
            return 0;
        }

        $correctCount   = 0;
        $totalQuestions = $quiz->questions()->count();

        foreach ($answers as $answer) {
            $question       = $answer->question;
            $correctOptions = $question->options()->where('is_correct', true)->pluck('id')->toArray();

            if ($question->type === 'single_choice') {
                if ($answer->option_id && in_array($answer->option_id, $correctOptions)) {
                    $correctCount++;
                }
            } elseif ($question->type === 'multi_choice') {
                $selectedIds = $answer->selected_option_ids ?? [];
                if (! empty($selectedIds) && array_diff($selectedIds, $correctOptions) === [] && count($selectedIds) === count($correctOptions)) {
                    $correctCount++;
                }
            }
        }

        return ($correctCount / $totalQuestions) * 100;
    }
}
