<?php
namespace App\Http\Controllers;

use App\Http\Resources\LessonAttachmentResource;
use App\Models\Lesson;
use App\Models\LessonResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LessonResourceController extends Controller
{
    /**
     * List all resources for a lesson.
     * User must be enrolled in the lesson's module.
     */
    public function index(Request $request, Lesson $lesson): AnonymousResourceCollection | JsonResponse
    {
        // Check if user is enrolled in this lesson's module
        if (! $this->userCanAccessLesson($request->user(), $lesson)) {
            return response()->json([
                'message' => 'You are not enrolled in this module.',
            ], Response::HTTP_FORBIDDEN);
        }

        $resources = $lesson->resources()
            ->orderBy('order_index')
            ->get();

        return LessonAttachmentResource::collection($resources);
    }

    /**
     * Get a single resource details.
     */
    public function show(Request $request, LessonResource $resource): LessonAttachmentResource | JsonResponse
    {
        if (! $this->userCanAccessLesson($request->user(), $resource->lesson)) {
            return response()->json([
                'message' => 'You are not enrolled in this module.',
            ], Response::HTTP_FORBIDDEN);
        }

        return new LessonAttachmentResource($resource);
    }

    /**
     * Get a temporary signed URL for downloading a resource.
     * This is the preferred method for Flutter apps.
     */
    public function getDownloadUrl(Request $request, LessonResource $resource): JsonResponse
    {
        if (! $this->userCanAccessLesson($request->user(), $resource->lesson)) {
            return response()->json([
                'message' => 'You are not enrolled in this module.',
            ], Response::HTTP_FORBIDDEN);
        }

        // If resource has an external URL, return it directly
        if ($resource->url) {
            return response()->json([
                'download_url' => $resource->url,
                'is_external'  => true,
                'filename'     => $resource->title,
                'resource'     => new LessonAttachmentResource($resource),
            ]);
        }

        // If resource has a storage path, return the direct API download endpoint
        if ($resource->storage_path) {
            $disk    = $resource->metadata['disk'] ?? Config::get('media.asset_disk', 'lesson_assets');
            $storage = Storage::disk($disk);

            if (! $storage->exists($resource->storage_path)) {
                return response()->json([
                    'message' => 'Resource file not found.',
                ], Response::HTTP_NOT_FOUND);
            }

            $metadata    = $resource->metadata ?? [];
            $downloadUrl = route('resources.download', ['resource' => $resource->id]);

            return response()->json([
                'download_url' => $downloadUrl,
                'is_external'  => false,
                'expires_at'   => null,
                'filename'     => $metadata['original_name'] ?? ($resource->title . '.' . ($metadata['extension'] ?? 'bin')),
                'file_size'    => $metadata['file_size'] ?? null,
                'mime_type'    => $metadata['mime_type'] ?? null,
                'resource'     => new LessonAttachmentResource($resource),
            ]);
        }

        return response()->json([
            'message' => 'Resource has no downloadable content.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * Direct file download (fallback for storage that doesn't support temporary URLs).
     */
    public function download(Request $request, LessonResource $resource): StreamedResponse | JsonResponse
    {
        if (! $this->userCanAccessLesson($request->user(), $resource->lesson)) {
            return response()->json([
                'message' => 'You are not enrolled in this module.',
            ], Response::HTTP_FORBIDDEN);
        }

        if (! $resource->storage_path) {
            return response()->json([
                'message' => 'Resource has no downloadable file.',
            ], Response::HTTP_NOT_FOUND);
        }

        $disk    = $resource->metadata['disk'] ?? Config::get('media.asset_disk', 'lesson_assets');
        $storage = Storage::disk($disk);

        if (! $storage->exists($resource->storage_path)) {
            return response()->json([
                'message' => 'Resource file not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $metadata = $resource->metadata ?? [];
        $filename = $metadata['original_name'] ?? ($resource->title . '.' . ($metadata['extension'] ?? 'bin'));
        $mimeType = $metadata['mime_type'] ?? 'application/octet-stream';

        return $storage->download($resource->storage_path, $filename, [
            'Content-Type' => $mimeType,
        ]);
    }

    /**
     * Stream a resource file (useful for audio/images that can be displayed inline).
     */
    public function stream(Request $request, LessonResource $resource): StreamedResponse | JsonResponse
    {
        if (! $this->userCanAccessLesson($request->user(), $resource->lesson)) {
            return response()->json([
                'message' => 'You are not enrolled in this module.',
            ], Response::HTTP_FORBIDDEN);
        }

        if (! $resource->storage_path) {
            return response()->json([
                'message' => 'Resource has no streamable file.',
            ], Response::HTTP_NOT_FOUND);
        }

        $disk    = $resource->metadata['disk'] ?? Config::get('media.asset_disk', 'lesson_assets');
        $storage = Storage::disk($disk);

        if (! $storage->exists($resource->storage_path)) {
            return response()->json([
                'message' => 'Resource file not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $metadata = $resource->metadata ?? [];
        $mimeType = $metadata['mime_type'] ?? 'application/octet-stream';
        $fileSize = $metadata['file_size'] ?? $storage->size($resource->storage_path);

        return response()->stream(function () use ($storage, $resource) {
            $stream = $storage->readStream($resource->storage_path);
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type'        => $mimeType,
            'Content-Length'      => $fileSize,
            'Content-Disposition' => 'inline',
            'Cache-Control'       => 'private, max-age=3600',
        ]);
    }

    /**
     * Check if the user can access the lesson (is enrolled in the module).
     */
    private function userCanAccessLesson($user, Lesson $lesson): bool
    {
        if (! $user) {
            return false;
        }

        // Admins and professors can access all lessons
        if (in_array($user->role, ['admin', 'professor'])) {
            return true;
        }

        // Check if user is enrolled in the lesson's module
        return $user->enrollments()
            ->where('module_id', $lesson->module_id)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->exists();
    }
}
