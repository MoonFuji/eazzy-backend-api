<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLessonResourceRequest;
use App\Http\Requests\Admin\UpdateLessonResourceRequest;
use App\Http\Resources\LessonAttachmentResource;
use App\Models\Lesson;
use App\Models\LessonResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    /**
     * Upload a file for a lesson resource.
     */
    public function upload(Request $request, Lesson $lesson): JsonResponse
    {
        $request->validate([
            'file'          => ['required', 'file', 'max:51200'], // 50MB max
            'title'         => ['nullable', 'string', 'max:191'],
            'resource_type' => ['nullable', 'string', 'in:pdf,image,audio,document,other'],
            'order_index'   => ['nullable', 'integer', 'min:0'],
        ]);

        $file         = $request->file('file');
        $extension    = $file->getClientOriginalExtension();
        $originalName = $file->getClientOriginalName();
        $mimeType     = $file->getMimeType();

        // Determine resource type from mime type if not provided
        $resourceType = $request->input('resource_type') ?? $this->detectResourceType($mimeType, $extension);

        // Generate storage path
        $fileName    = Str::uuid() . '.' . $extension;
        $storagePath = sprintf('lessons/%d/resources/%s', $lesson->id, $fileName);

        // Store the file
        $disk    = Config::get('media.asset_disk', 'lesson_assets');
        $storage = Storage::disk($disk);

        $result = $storage->putFileAs(
            dirname($storagePath),
            $file,
            basename($storagePath)
        );

        if (! $result) {
            return response()->json([
                'message' => 'Failed to upload file to storage.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        // Get file size
        $fileSize = $file->getSize();

        // Create the resource record
        $resource = LessonResource::create([
            'lesson_id'     => $lesson->id,
            'title'         => $request->input('title') ?? pathinfo($originalName, PATHINFO_FILENAME),
            'resource_type' => $resourceType,
            'storage_path'  => $storagePath,
            'metadata'      => [
                'original_name' => $originalName,
                'mime_type'     => $mimeType,
                'extension'     => $extension,
                'file_size'     => $fileSize,
                'disk'          => $disk,
            ],
            'order_index'   => $request->input('order_index') ?? $this->nextOrderIndex($lesson),
        ]);

        return response()->json([
            'message'  => 'File uploaded successfully.',
            'resource' => new LessonAttachmentResource($resource),
        ], Response::HTTP_CREATED);
    }

    /**
     * Replace the file for an existing resource.
     */
    public function replaceFile(Request $request, LessonResource $lessonResource): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:51200'], // 50MB max
        ]);

        $file         = $request->file('file');
        $extension    = $file->getClientOriginalExtension();
        $originalName = $file->getClientOriginalName();
        $mimeType     = $file->getMimeType();

        $disk    = Config::get('media.asset_disk', 'lesson_assets');
        $storage = Storage::disk($disk);

        // Delete old file if exists
        if ($lessonResource->storage_path && $storage->exists($lessonResource->storage_path)) {
            $storage->delete($lessonResource->storage_path);
        }

        // Generate new storage path
        $fileName    = Str::uuid() . '.' . $extension;
        $storagePath = sprintf('lessons/%d/resources/%s', $lessonResource->lesson_id, $fileName);

        $result = $storage->putFileAs(
            dirname($storagePath),
            $file,
            basename($storagePath)
        );

        if (! $result) {
            return response()->json([
                'message' => 'Failed to upload file to storage.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $fileSize = $file->getSize();

        // Update the resource
        $lessonResource->update([
            'storage_path' => $storagePath,
            'url'          => null, // Clear URL since we now have a stored file
            'metadata'     => array_merge($lessonResource->metadata ?? [], [
                'original_name' => $originalName,
                'mime_type'     => $mimeType,
                'extension'     => $extension,
                'file_size'     => $fileSize,
                'disk'          => $disk,
                'replaced_at'   => now()->toIso8601String(),
            ]),
        ]);

        return response()->json([
            'message'  => 'File replaced successfully.',
            'resource' => new LessonAttachmentResource($lessonResource->fresh()),
        ]);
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
        // Delete the file from storage if it exists
        if ($lessonResource->storage_path) {
            $disk    = $lessonResource->metadata['disk'] ?? Config::get('media.asset_disk', 'lesson_assets');
            $storage = Storage::disk($disk);

            if ($storage->exists($lessonResource->storage_path)) {
                $storage->delete($lessonResource->storage_path);
            }
        }

        $lessonResource->delete();

        return response()->noContent();
    }

    /**
     * Reorder resources for a lesson.
     */
    public function reorder(Request $request, Lesson $lesson): JsonResponse
    {
        $validated = $request->validate([
            'resource_ids'   => ['required', 'array'],
            'resource_ids.*' => ['integer', 'exists:lesson_resources,id'],
        ]);

        foreach ($validated['resource_ids'] as $index => $resourceId) {
            LessonResource::where('id', $resourceId)
                ->where('lesson_id', $lesson->id)
                ->update(['order_index' => $index]);
        }

        $resources = $lesson->resources()->orderBy('order_index')->get();

        return response()->json([
            'message'   => 'Resources reordered successfully.',
            'resources' => LessonAttachmentResource::collection($resources),
        ]);
    }

    private function nextOrderIndex(Lesson $lesson): int
    {
        return (int) $lesson->resources()->max('order_index') + 1;
    }

    private function detectResourceType(string $mimeType, string $extension): string
    {
        // Check by mime type first
        if (str_starts_with($mimeType, 'image/')) {
            return 'image';
        }
        if (str_starts_with($mimeType, 'audio/')) {
            return 'audio';
        }
        if ($mimeType === 'application/pdf') {
            return 'pdf';
        }
        if (in_array($mimeType, [
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain',
        ])) {
            return 'document';
        }

        // Fallback to extension
        $extensionMap = [
            'pdf'  => 'pdf',
            'doc'  => 'document',
            'docx' => 'document',
            'xls'  => 'document',
            'xlsx' => 'document',
            'ppt'  => 'document',
            'pptx' => 'document',
            'txt'  => 'document',
            'jpg'  => 'image',
            'jpeg' => 'image',
            'png'  => 'image',
            'gif'  => 'image',
            'webp' => 'image',
            'svg'  => 'image',
            'mp3'  => 'audio',
            'wav'  => 'audio',
            'ogg'  => 'audio',
            'm4a'  => 'audio',
        ];

        return $extensionMap[strtolower($extension)] ?? 'other';
    }
}
