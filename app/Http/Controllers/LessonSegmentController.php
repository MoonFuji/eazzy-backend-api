<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesDeviceSession;
use App\Models\Lesson;
use App\Services\LessonDownloadService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;

class LessonSegmentController extends Controller
{
    use ResolvesDeviceSession;

    public function show(Request $request, Lesson $lesson, string $segment, LessonDownloadService $downloads)
    {
        $deviceSession = $this->resolveDeviceSessionOrAbort($request);

        try {
            $downloads->assertLessonAccess($lesson, $request->user());
            $downloads->assertDeviceIntegrity($deviceSession);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        }

        $disk = Config::get('media.asset_disk');
        $path = sprintf('lessons/%d/segments/%s', $lesson->id, $segment);

        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path);
    }
}
