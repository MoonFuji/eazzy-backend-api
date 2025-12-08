<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesDeviceSession;
use App\Models\Lesson;
use App\Services\LessonDownloadService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;

class LessonManifestController extends Controller
{
    use ResolvesDeviceSession;

    public function show(Request $request, Lesson $lesson, LessonDownloadService $downloads)
    {
        $deviceSession = $this->resolveDeviceSessionOrAbort($request);

        try {
            $downloads->assertLessonAccess($lesson, $request->user());
            $downloads->assertDeviceIntegrity($deviceSession);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        }

        $lesson->loadMissing('asset');

        if (! $lesson->asset || $lesson->asset->transcode_status !== 'ready') {
            abort(404, 'Lesson asset is not ready for download.');
        }

        $disk = Config::get('media.asset_disk');
        $path = $lesson->asset->manifest_path;

        abort_unless(Storage::disk($disk)->exists($path), 404);

        // Read the manifest from storage
        $manifest = Storage::disk($disk)->get($path);

        // The manifest was already rewritten by TranscodeLesson job to use:
        // /api/lessons/{lesson}/segments/{file}
        // No additional rewriting needed here

        return response($manifest, 200)
            ->header('Content-Type', 'application/vnd.apple.mpegurl')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }
}
