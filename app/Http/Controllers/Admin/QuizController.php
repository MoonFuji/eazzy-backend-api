<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreQuizRequest;
use App\Http\Resources\QuizResource;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class QuizController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Quiz::query()
            ->with(['lesson:id,title,module_id', 'lesson.module:id,title'])
            ->withCount('questions')
            ->orderBy('created_at', 'desc');

        if ($request->filled('lesson_id')) {
            $query->where('lesson_id', $request->integer('lesson_id'));
        }

        if ($request->filled('is_published')) {
            $query->where('is_published', $request->boolean('is_published'));
        }

        if ($request->filled('is_mandatory')) {
            $query->where('is_mandatory', $request->boolean('is_mandatory'));
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->string('search') . '%');
        }

        $quizzes = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return QuizResource::collection($quizzes);
    }

    public function lessonQuiz(Lesson $lesson): JsonResponse
    {
        $quiz = $lesson->quiz;

        if (! $quiz) {
            return response()->json(['message' => 'No quiz found for this lesson'], 404);
        }

        $quiz->load(['questions.options']);

        return response()->json(['quiz' => new QuizResource($quiz)]);
    }

    public function store(StoreQuizRequest $request): JsonResponse
    {
        $lesson = Lesson::findOrFail($request->lesson_id);

        $quiz = Quiz::create([
            'lesson_id'     => $lesson->id,
            'title'         => $request->title,
            'is_mandatory'  => $request->boolean('is_mandatory', false),
            'time_limit'    => $request->integer('time_limit'),
            'passing_score' => $request->integer('passing_score'),
            'is_published'  => $request->boolean('is_published', false),
        ]);

        return response()->json(['quiz' => new QuizResource($quiz)], 201);
    }

    public function update(Request $request, Quiz $quiz): JsonResponse
    {
        $validated = $request->validate([
            'title'         => 'string|max:180',
            'is_mandatory'  => 'boolean',
            'time_limit'    => 'nullable|integer|min:0',
            'passing_score' => 'integer|min:0|max:100',
            'is_published'  => 'boolean',
        ]);

        $quiz->update($validated);

        return response()->json(['quiz' => new QuizResource($quiz)]);
    }

    public function show(Quiz $quiz): JsonResponse
    {
        $quiz->load(['questions.options']);

        return response()->json(['quiz' => new QuizResource($quiz)]);
    }

    public function destroy(Quiz $quiz): JsonResponse
    {
        $quiz->delete();

        return response()->json(null, 204);
    }

    public function storeQuestion(Request $request, Quiz $quiz): JsonResponse
    {
        $validated = $request->validate([
            'prompt'                => 'required|string',
            'type'                  => 'required|in:single_choice,multi_choice',
            'order_index'           => 'integer|min:0',
            'options'               => 'required|array|min:1',
            'options.*.text'        => 'required|string',
            'options.*.is_correct'  => 'required|boolean',
            'options.*.order_index' => 'integer|min:0',
        ]);

        $question = QuizQuestion::create([
            'quiz_id'     => $quiz->id,
            'prompt'      => $validated['prompt'],
            'type'        => $validated['type'],
            'order_index' => $validated['order_index'] ?? 0,
        ]);

        foreach ($validated['options'] as $optionData) {
            QuizOption::create([
                'quiz_question_id' => $question->id,
                'text'             => $optionData['text'],
                'is_correct'       => $optionData['is_correct'],
                'order_index'      => $optionData['order_index'] ?? 0,
            ]);
        }

        $question->load('options');

        return response()->json(['question' => $question], 201);
    }

    public function updateQuestion(Request $request, QuizQuestion $question): JsonResponse
    {
        $validated = $request->validate([
            'prompt'      => 'string',
            'type'        => 'in:single_choice,multi_choice',
            'order_index' => 'integer|min:0',
        ]);

        $question->update($validated);

        return response()->json(['question' => $question]);
    }

    public function destroyQuestion(QuizQuestion $question): JsonResponse
    {
        $question->delete();

        return response()->json(null, 204);
    }
}
