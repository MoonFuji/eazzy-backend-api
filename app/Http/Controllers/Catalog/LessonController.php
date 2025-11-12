<?php
namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Http\Resources\QuizResource;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonController extends Controller
{
    public function show(Lesson $lesson): JsonResource
    {
        if (! $lesson->is_published || ! $lesson->module || ! $lesson->module->is_published) {
            abort(404);
        }

        $lesson->load([
            'module:id,title,slug',
            'resources' => fn($resourceQuery) => $resourceQuery->orderBy('order_index'),
        ]);

        return new LessonResource($lesson);
    }

    public function getQuiz(Lesson $lesson): JsonResponse
    {
        if (! $lesson->is_published || ! $lesson->module || ! $lesson->module->is_published) {
            abort(404);
        }

        $quiz = $lesson->quiz()->where('is_published', true)->first();

        if (! $quiz) {
            return response()->json(['message' => 'No published quiz found for this lesson'], 404);
        }

        $quiz->load(['questions.options']);

        return response()->json([
            'quiz' => new QuizResource($quiz),
        ]);
    }
}
