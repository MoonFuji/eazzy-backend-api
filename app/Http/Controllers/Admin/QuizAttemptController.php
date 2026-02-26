<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\QuizAttemptResource;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class QuizAttemptController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = QuizAttempt::query()
            ->with([
                'student:id,full_name,email',
                'quiz:id,title,lesson_id,passing_score',
                'quiz.lesson:id,title,module_id',
                'quiz.lesson.module:id,title',
            ])
            ->orderBy('created_at', 'desc');

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        if ($request->filled('quiz_id')) {
            $query->where('quiz_id', $request->integer('quiz_id'));
        }

        if ($request->filled('lesson_id')) {
            $query->whereHas('quiz', fn($q) => $q->where('lesson_id', $request->integer('lesson_id')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('passed')) {
            $query->whereHas('quiz', function ($q) use ($request) {
                if ($request->boolean('passed')) {
                    $q->whereColumn('quiz_attempts.score', '>=', 'quizzes.passing_score');
                } else {
                    $q->whereColumn('quiz_attempts.score', '<', 'quizzes.passing_score');
                }
            });
        }

        if ($request->filled('from_date')) {
            $query->where('created_at', '>=', Carbon::parse($request->string('from_date'))->startOfDay());
        }

        if ($request->filled('to_date')) {
            $query->where('created_at', '<=', Carbon::parse($request->string('to_date'))->endOfDay());
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->whereHas('student', fn($q) => $q
                    ->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
            );
        }

        $attempts = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return QuizAttemptResource::collection($attempts);
    }

    public function show(QuizAttempt $quizAttempt): QuizAttemptResource
    {
        $quizAttempt->load([
            'student',
            'quiz.lesson.module',
            'quiz.questions.options',
            'answers.question',
            'answers.option',
        ]);

        return new QuizAttemptResource($quizAttempt);
    }

    public function update(Request $request, QuizAttempt $quizAttempt): JsonResponse
    {
        $validated = $request->validate([
            'score'        => 'numeric|min:0|max:100',
            'status'       => 'string|in:in_progress,submitted,graded',
            'submitted_at' => 'nullable|date',
        ]);

        $quizAttempt->update($validated);
        $quizAttempt->load(['student', 'quiz']);

        return response()->json(['attempt' => new QuizAttemptResource($quizAttempt->fresh())]);
    }

    public function destroy(QuizAttempt $quizAttempt): JsonResponse
    {
        $quizAttempt->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function studentAttempts(User $user): AnonymousResourceCollection
    {
        $attempts = QuizAttempt::where('student_id', $user->id)
            ->with(['quiz:id,title,lesson_id,passing_score', 'quiz.lesson:id,title'])
            ->orderBy('created_at', 'desc')
            ->get();

        return QuizAttemptResource::collection($attempts);
    }

    public function quizAttempts(Quiz $quiz): AnonymousResourceCollection
    {
        $attempts = $quiz->attempts()
            ->with('student:id,full_name,email')
            ->orderBy('created_at', 'desc')
            ->get();

        return QuizAttemptResource::collection($attempts);
    }

    public function quizStats(Quiz $quiz): JsonResponse
    {
        $attempts = $quiz->attempts()->where('status', 'graded')->get();

        if ($attempts->isEmpty()) {
            return response()->json([
                'quiz'           => ['id' => $quiz->id, 'title' => $quiz->title],
                'total_attempts' => 0,
                'message'        => 'No graded attempts yet',
            ]);
        }

        $stats = [
            'quiz'               => [
                'id'            => $quiz->id,
                'title'         => $quiz->title,
                'passing_score' => $quiz->passing_score,
            ],
            'total_attempts'     => $attempts->count(),
            'unique_students'    => $attempts->unique('student_id')->count(),
            'avg_score'          => round($attempts->avg('score'), 2),
            'min_score'          => $attempts->min('score'),
            'max_score'          => $attempts->max('score'),
            'passed_count'       => $attempts->where('score', '>=', $quiz->passing_score)->count(),
            'failed_count'       => $attempts->where('score', '<', $quiz->passing_score)->count(),
            'pass_rate'          => round($attempts->where('score', '>=', $quiz->passing_score)->count() / $attempts->count() * 100, 1),
            'score_distribution' => [
                '0-20'   => $attempts->whereBetween('score', [0, 20])->count(),
                '21-40'  => $attempts->whereBetween('score', [21, 40])->count(),
                '41-60'  => $attempts->whereBetween('score', [41, 60])->count(),
                '61-80'  => $attempts->whereBetween('score', [61, 80])->count(),
                '81-100' => $attempts->whereBetween('score', [81, 100])->count(),
            ],
        ];

        return response()->json($stats);
    }

    public function resetStudentAttempts(User $user, Quiz $quiz): JsonResponse
    {
        $deleted = QuizAttempt::where('student_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->delete();

        return response()->json([
            'message' => "Deleted {$deleted} attempts",
            'deleted' => $deleted,
        ]);
    }

    public function stats(): JsonResponse
    {
        $stats = [
            'total_attempts'     => QuizAttempt::count(),
            'graded_attempts'    => QuizAttempt::where('status', 'graded')->count(),
            'in_progress'        => QuizAttempt::where('status', 'in_progress')->count(),
            'submitted'          => QuizAttempt::where('status', 'submitted')->count(),
            'attempts_today'     => QuizAttempt::where('created_at', '>=', now()->startOfDay())->count(),
            'attempts_this_week' => QuizAttempt::where('created_at', '>=', now()->startOfWeek())->count(),
            'avg_score'          => round(QuizAttempt::where('status', 'graded')->avg('score') ?? 0, 2),
            'unique_students'    => QuizAttempt::distinct('student_id')->count('student_id'),
        ];

        return response()->json($stats);
    }
}
