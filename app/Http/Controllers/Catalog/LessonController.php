<?php
namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Models\Lesson;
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
}
