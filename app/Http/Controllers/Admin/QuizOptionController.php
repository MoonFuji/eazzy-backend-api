<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuizOptionResource;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class QuizOptionController extends Controller
{
    public function index(QuizQuestion $question): AnonymousResourceCollection
    {
        $options = $question->options()->orderBy('order_index')->get();

        return QuizOptionResource::collection($options);
    }

    public function store(Request $request, QuizQuestion $question): JsonResponse
    {
        $validated = $request->validate([
            'text'        => 'required|string|max:1000',
            'is_correct'  => 'required|boolean',
            'order_index' => 'integer|min:0',
        ]);

        $validated['quiz_question_id'] = $question->id;
        $validated['order_index']      = $validated['order_index'] ?? $this->nextOrderIndex($question);

        $option = QuizOption::create($validated);

        return response()->json(['option' => new QuizOptionResource($option)], Response::HTTP_CREATED);
    }

    public function show(QuizOption $option): QuizOptionResource
    {
        return new QuizOptionResource($option);
    }

    public function update(Request $request, QuizOption $option): JsonResponse
    {
        $validated = $request->validate([
            'text'        => 'string|max:1000',
            'is_correct'  => 'boolean',
            'order_index' => 'integer|min:0',
        ]);

        $option->update($validated);

        return response()->json(['option' => new QuizOptionResource($option->fresh())]);
    }

    public function destroy(QuizOption $option): JsonResponse
    {
        $option->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function reorder(Request $request, QuizQuestion $question): JsonResponse
    {
        $validated = $request->validate([
            'option_ids'   => 'required|array',
            'option_ids.*' => 'integer|exists:quiz_options,id',
        ]);

        foreach ($validated['option_ids'] as $index => $optionId) {
            QuizOption::where('id', $optionId)
                ->where('quiz_question_id', $question->id)
                ->update(['order_index' => $index]);
        }

        return response()->json([
            'message' => 'Options reordered successfully',
            'options' => QuizOptionResource::collection($question->options()->orderBy('order_index')->get()),
        ]);
    }

    public function bulkCreate(Request $request, QuizQuestion $question): JsonResponse
    {
        $validated = $request->validate([
            'options'               => 'required|array|min:1',
            'options.*.text'        => 'required|string|max:1000',
            'options.*.is_correct'  => 'required|boolean',
            'options.*.order_index' => 'integer|min:0',
        ]);

        $currentMaxIndex = $question->options()->max('order_index') ?? -1;
        $created         = [];

        foreach ($validated['options'] as $index => $optionData) {
            $option = QuizOption::create([
                'quiz_question_id' => $question->id,
                'text'             => $optionData['text'],
                'is_correct'       => $optionData['is_correct'],
                'order_index'      => $optionData['order_index'] ?? ($currentMaxIndex + $index + 1),
            ]);
            $created[] = $option;
        }

        return response()->json([
            'message' => 'Options created successfully',
            'options' => QuizOptionResource::collection(collect($created)),
        ], Response::HTTP_CREATED);
    }

    private function nextOrderIndex(QuizQuestion $question): int
    {
        return (int) $question->options()->max('order_index') + 1;
    }
}
