<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\TranscodeLesson;
use App\Models\Lesson;
use App\Models\LessonAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LessonVideoController extends Controller
{
    public function store(Request $request, Lesson $lesson)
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

        if (!$result) {
            Log::error('Failed to upload video file - putFileAs returned false', [
                'disk' => $disk,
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
        ], 202)
            ->header('Content-Type', 'application/json');
    }
}
