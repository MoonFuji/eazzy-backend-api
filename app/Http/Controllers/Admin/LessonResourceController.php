<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLessonResourceRequest;
use App\Http\Requests\Admin\UpdateLessonResourceRequest;
use App\Http\Resources\LessonAttachmentResource;
use App\Models\Lesson;
use App\Models\LessonResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class LessonResourceController extends Controller
{
    public function index(Lesson $lesson): AnonymousResourceCollection
    {
        $resources = $lesson->resources()->orderBy('order_index')->get();

        return LessonAttachmentResource::collection($resources);
    }

    public function store(StoreLessonResourceRequest $request, Lesson $lesson)
    {
        $data                = $request->validated();
        $data['lesson_id']   = $lesson->id;
        $data['order_index'] = $data['order_index'] ?? $this->nextOrderIndex($lesson);

        $resource = LessonResource::create($data);

        return (new LessonAttachmentResource($resource))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(LessonResource $lessonResource): LessonAttachmentResource
    {
        return new LessonAttachmentResource($lessonResource);
    }

    public function update(UpdateLessonResourceRequest $request, LessonResource $lessonResource): LessonAttachmentResource
    {
        $data = $request->validated();

        if (isset($data['order_index']) === false && $lessonResource->order_index === null) {
            $data['order_index'] = $this->nextOrderIndex($lessonResource->lesson);
        }

        $lessonResource->update($data);

        return new LessonAttachmentResource($lessonResource->refresh());
    }

    public function destroy(LessonResource $lessonResource): JsonResponse
    {
        $lessonResource->delete();

        return response()->noContent();
    }

    private function nextOrderIndex(Lesson $lesson): int
    {
        return (int) $lesson->resources()->max('order_index') + 1;
    }
}
