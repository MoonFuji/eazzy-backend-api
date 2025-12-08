<?php
namespace App\Http\Controllers;

use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LessonThumbnailController extends Controller
{
    /**
     * Get thumbnail URL for a lesson (accessible to enrolled students).
     * Returns a direct download URL or the thumbnail data.
     */
    public function getThumbnailUrl(Request $request, Lesson $lesson): JsonResponse
    {
        // Check if user is enrolled in this lesson's module
        if (! $this->userCanAccessLesson($request->user(), $lesson)) {
            return response()->json([
                'message' => 'You are not enrolled in this module.',
            ], Response::HTTP_FORBIDDEN);
        }

        $asset = $lesson->asset;

        if (! $asset || ! $asset->thumbnail_path) {
            return response()->json([
                'message' => 'No thumbnail available for this lesson.',
            ], Response::HTTP_NOT_FOUND);
        }

        $disk    = Config::get('media.asset_disk', 'lesson_assets');
        $storage = Storage::disk($disk);

        if (! $storage->exists($asset->thumbnail_path)) {
            return response()->json([
                'message' => 'Thumbnail file not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        // Return the direct API stream endpoint URL
        $thumbnailUrl = route('lessons.thumbnail.stream', ['lesson' => $lesson->id]);

        return response()->json([
            'thumbnail_url' => $thumbnailUrl,
            'lesson_id'     => $lesson->id,
            'lesson_title'  => $lesson->title,
        ], Response::HTTP_OK);
    }

    /**
     * Stream the thumbnail image directly (inline display).
     * Used by Flutter apps to display thumbnails without downloading.
     */
    public function stream(Request $request, Lesson $lesson): StreamedResponse | JsonResponse
    {
        // Check if user is enrolled in this lesson's module
        if (! $this->userCanAccessLesson($request->user(), $lesson)) {
            return response()->json([
                'message' => 'You are not enrolled in this module.',
            ], Response::HTTP_FORBIDDEN);
        }

        $asset = $lesson->asset;

        if (! $asset || ! $asset->thumbnail_path) {
            return response()->json([
                'message' => 'No thumbnail available for this lesson.',
            ], Response::HTTP_NOT_FOUND);
        }

        $disk    = Config::get('media.asset_disk', 'lesson_assets');
        $storage = Storage::disk($disk);

        if (! $storage->exists($asset->thumbnail_path)) {
            return response()->json([
                'message' => 'Thumbnail file not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $extension = pathinfo($asset->thumbnail_path, PATHINFO_EXTENSION);
        $mimeType  = $this->getMimeType($extension);

        return response()->stream(function () use ($storage, $asset) {
            $stream = $storage->readStream($asset->thumbnail_path);
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type'        => $mimeType,
            'Content-Disposition' => 'inline',
            'Cache-Control'       => 'public, max-age=86400', // Cache for 24 hours
        ]);
    }

    /**
     * Download the thumbnail file.
     * Used when the app needs to download and store the thumbnail locally.
     */
    public function download(Request $request, Lesson $lesson): StreamedResponse | JsonResponse
    {
        // Check if user is enrolled in this lesson's module
        if (! $this->userCanAccessLesson($request->user(), $lesson)) {
            return response()->json([
                'message' => 'You are not enrolled in this module.',
            ], Response::HTTP_FORBIDDEN);
        }

        $asset = $lesson->asset;

        if (! $asset || ! $asset->thumbnail_path) {
            return response()->json([
                'message' => 'No thumbnail available for this lesson.',
            ], Response::HTTP_NOT_FOUND);
        }

        $disk    = Config::get('media.asset_disk', 'lesson_assets');
        $storage = Storage::disk($disk);

        if (! $storage->exists($asset->thumbnail_path)) {
            return response()->json([
                'message' => 'Thumbnail file not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $extension = pathinfo($asset->thumbnail_path, PATHINFO_EXTENSION);
        $mimeType  = $this->getMimeType($extension);
        $filename  = sprintf('%s-thumbnail.%s', $lesson->slug, $extension);

        return $storage->download($asset->thumbnail_path, $filename, [
            'Content-Type' => $mimeType,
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

    /**
     * Determine MIME type based on file extension.
     */
    private function getMimeType(string $extension): string
    {
        return match (strtolower($extension)) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'   => 'image/png',
            'webp'  => 'image/webp',
            default => 'application/octet-stream',
        };
    }
}
