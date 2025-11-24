<?php
namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Concerns\ResolvesDeviceSession;
use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Http\Resources\QuizResource;
use App\Models\Lesson;
use App\Services\LessonDownloadService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Log;

class LessonController extends Controller
{
    use ResolvesDeviceSession;

    public function show(Request $request, Lesson $lesson, LessonDownloadService $downloads): JsonResource
    {
        if (! $lesson->is_published || ! $lesson->module || ! $lesson->module->is_published) {
            abort(404);
        }

        $lesson->load([
            'module:id,title,slug,is_published',
            'resources' => fn($resourceQuery) => $resourceQuery->orderBy('order_index'),
            'asset',
        ]);

        $downloadBundle = null;
        $deviceSession  = $this->resolveDeviceSession($request);

        if ($deviceSession && $request->user()) {
            try {
                $downloadBundle = $downloads->prepareDownloadBundle($lesson, $request->user(), $deviceSession);
            } catch (AuthorizationException $exception) {
                $downloadBundle = null;
            } catch (\Throwable $exception) {
                Log::warning('Unable to build download bundle for lesson', [
                    'lesson_id' => $lesson->id,
                    'user_id'   => $request->user()->id,
                    'error'     => $exception->getMessage(),
                ]);
            }
        }

        if ($downloadBundle) {
            $lesson->setAttribute('download_bundle', $downloadBundle);
        }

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
