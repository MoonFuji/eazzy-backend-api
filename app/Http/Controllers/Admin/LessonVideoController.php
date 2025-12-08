<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\TranscodeLesson;
use App\Models\Lesson;
use App\Models\LessonAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class LessonVideoController extends Controller
{
    /**
     * Upload and transcode a lesson video.
     */
    public function store(Request $request, Lesson $lesson): JsonResponse
    {
        // Ensure JSON response
        $request->headers->set('Accept', 'application/json');

        $data = $request->validate([
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/quicktime,video/webm', 'max:204800'], // 200MB default
        ]);

        $disk       = Config::get('media.asset_disk');
        $storage    = Storage::disk($disk);
        $sourcePath = sprintf('lessons/%d/source/%s', $lesson->id, $data['video']->getClientOriginalName());

        $result = $storage->putFileAs(
            dirname($sourcePath),
            $data['video'],
            basename($sourcePath)
        );

        if (! $result) {
            Log::error('Failed to upload video file - putFileAs returned false', [
                'disk'       => $disk,
                'sourcePath' => $sourcePath,
            ]);
            throw new \RuntimeException('Failed to upload video file to storage.');
        }

        $asset = LessonAsset::firstOrNew(['lesson_id' => $lesson->id]);
        $asset->fill([
            'source_path'      => $sourcePath,
            'transcode_status' => 'pending',
            'manifest_path'    => sprintf('lessons/%d/master.m3u8', $lesson->id),
            'segment_prefix'   => sprintf('lessons/%d/segments/segment', $lesson->id),
        ]);
        $asset->save();

        TranscodeLesson::dispatch($lesson->id);

        return response()->json([
            'message' => 'Video uploaded successfully. Transcoding has been queued.',
            'asset'   => $asset->fresh(),
        ], Response::HTTP_ACCEPTED)
            ->header('Content-Type', 'application/json');
    }

    /**
     * Upload a thumbnail for the lesson video.
     * Stores the thumbnail on MinIO and saves the path in lesson_assets.thumbnail_path.
     */
    public function uploadThumbnail(Request $request, Lesson $lesson): JsonResponse
    {
        $request->headers->set('Accept', 'application/json');

        $data = $request->validate([
            'thumbnail' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:10240'], // 10MB max
        ]);

        $disk          = Config::get('media.asset_disk');
        $storage       = Storage::disk($disk);
        $file          = $data['thumbnail'];
        $extension     = $file->getClientOriginalExtension();
        $thumbnailPath = sprintf('lessons/%d/thumbnails/%s.%s', $lesson->id, \Illuminate\Support\Str::uuid(), $extension);

        $result = $storage->putFileAs(
            dirname($thumbnailPath),
            $file,
            basename($thumbnailPath)
        );

        if (! $result) {
            Log::error('Failed to upload thumbnail file - putFileAs returned false', [
                'disk'          => $disk,
                'thumbnailPath' => $thumbnailPath,
            ]);
            throw new \RuntimeException('Failed to upload thumbnail file to storage.');
        }

        // Get or create the lesson asset and update thumbnail path
        $asset = LessonAsset::firstOrNew(['lesson_id' => $lesson->id]);

        // Delete old thumbnail if it exists
        if ($asset->thumbnail_path && $storage->exists($asset->thumbnail_path)) {
            $storage->delete($asset->thumbnail_path);
        }

        $asset->thumbnail_path = $thumbnailPath;

        // Only create the asset if it doesn't exist; don't save unnecessary transcode data
        if (! $asset->exists) {
            $asset->transcode_status = 'missing_source';
            $asset->manifest_path    = sprintf('lessons/%d/master.m3u8', $lesson->id);
            $asset->segment_prefix   = sprintf('lessons/%d/segments/segment', $lesson->id);
        }

        $asset->save();

        return response()->json([
            'message' => 'Thumbnail uploaded successfully.',
            'asset'   => $asset->fresh(),
        ], Response::HTTP_CREATED)
            ->header('Content-Type', 'application/json');
    }
}
