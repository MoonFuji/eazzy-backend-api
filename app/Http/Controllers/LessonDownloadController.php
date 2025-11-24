<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesDeviceSession;
use App\Models\Lesson;
use App\Services\LessonDownloadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonDownloadController extends Controller
{
    use ResolvesDeviceSession;

    public function __construct(private readonly LessonDownloadService $downloads)
    {
    }

    public function issueLicense(Request $request, Lesson $lesson): JsonResponse
    {
        $validated = $request->validate([
            'license_token' => ['required', 'string'],
        ]);

        $deviceSession = $this->resolveDeviceSessionOrAbort($request);

        $payload = $this->downloads->issueLicense(
            $validated['license_token'],
            $lesson,
            $request->user(),
            $deviceSession
        );

        return response()->json(['data' => $payload]);
    }

    public function complete(Request $request, Lesson $lesson): JsonResponse
    {
        $validated = $request->validate([
            'bytes_downloaded' => ['required', 'integer', 'min:0'],
            'bytes_total'      => ['nullable', 'integer', 'min:0'],
            'checksum'         => ['nullable', 'string', 'max:128'],
            'network_state'    => ['nullable', 'string', 'max:32'],
            'notes'            => ['nullable', 'string', 'max:500'],
        ]);

        $deviceSession = $this->resolveDeviceSessionOrAbort($request);

        $download = $this->downloads->markDownloadComplete(
            $lesson,
            $request->user(),
            $deviceSession,
            $validated
        );

        return response()->json([
            'message'  => 'Download recorded successfully.',
            'download' => [
                'id'                 => $download->id,
                'bytes_downloaded'   => $download->bytes_downloaded,
                'bytes_total'        => $download->bytes_total,
                'checksum'           => $download->checksum,
                'downloaded_at'      => optional($download->downloaded_at)->toIso8601String(),
                'license_expires_at' => optional($download->license_expires_at)->toIso8601String(),
            ],
        ]);
    }
}
