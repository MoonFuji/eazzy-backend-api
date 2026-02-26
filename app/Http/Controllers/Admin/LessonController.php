<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLessonRequest;
use App\Http\Requests\Admin\UpdateLessonRequest;
use App\Http\Resources\LessonResource;
use App\Models\Lesson;
use App\Models\Module;
use App\Support\SlugGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class LessonController extends Controller
{
    public function index(Module $module): AnonymousResourceCollection
    {
        $lessons = $module
            ->lessons()
            ->orderBy('order_index')
            ->with(['resources' => fn($q) => $q->orderBy('order_index')])
            ->get();

        return LessonResource::collection($lessons);
    }

    public function store(StoreLessonRequest $request, Module $module)
    {
        $data                = $request->validated();
        $data['module_id']   = $module->id;
        $data['order_index'] = $data['order_index'] ?? $this->nextOrderIndex($module);
        $data['slug']        = $data['slug'] ?? SlugGenerator::generate(
            'lessons',
            $data['title'],
            'slug',
            fn($query) => $query->where('module_id', $module->id)
        );

        if (($data['is_published'] ?? false) && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        if (($data['is_published'] ?? null) === false) {
            $data['published_at'] = null;
        }

        $lesson = Lesson::create($data)->fresh(['resources']);

        return (new LessonResource($lesson))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Lesson $lesson): LessonResource
    {
        $lesson->load(['resources' => fn($q) => $q->orderBy('order_index')]);

        return new LessonResource($lesson);
    }

    public function update(UpdateLessonRequest $request, Lesson $lesson): LessonResource
    {
        $data = $request->validated();

        if (array_key_exists('is_published', $data)) {
            if ($data['is_published'] && empty($data['published_at'])) {
                $data['published_at'] = now();
            }

            if (! $data['is_published']) {
                $data['published_at'] = null;
            }
        }

        if (isset($data['order_index']) === false && $lesson->order_index === null) {
            $data['order_index'] = $this->nextOrderIndex($lesson->module);
        }

        $lesson->update($data);

        return new LessonResource($lesson->fresh(['resources']));
    }

    public function destroy(Lesson $lesson): JsonResponse
    {
        $lesson->delete();

        return response()->noContent();
    }

    private function nextOrderIndex(Module $module): int
    {
        return (int) $module->lessons()->max('order_index') + 1;
    }
}
