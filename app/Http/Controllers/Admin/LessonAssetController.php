<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\LessonAssetResource;
use App\Jobs\TranscodeLesson;
use App\Models\Lesson;
use App\Models\LessonAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class LessonAssetController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = LessonAsset::query()
            ->with(['lesson:id,title,module_id', 'lesson.module:id,title'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('lesson_id')) {
            $query->where('lesson_id', $request->integer('lesson_id'));
        }

        if ($request->filled('transcode_status')) {
            $query->where('transcode_status', $request->string('transcode_status'));
        }

        if ($request->filled('module_id')) {
            $query->whereHas('lesson', fn($q) => $q->where('module_id', $request->integer('module_id')));
        }

        $assets = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return LessonAssetResource::collection($assets);
    }

    public function show(LessonAsset $lessonAsset): LessonAssetResource
    {
        $lessonAsset->load(['lesson.module']);

        return new LessonAssetResource($lessonAsset);
    }

    public function update(Request $request, LessonAsset $lessonAsset): JsonResponse
    {
        $validated = $request->validate([
            'transcode_status' => 'string|in:pending,processing,ready,failed',
            'thumbnail_path'   => 'nullable|string',
        ]);

        $lessonAsset->update($validated);
        $lessonAsset->load(['lesson.module']);

        return response()->json(['asset' => new LessonAssetResource($lessonAsset->fresh())]);
    }

    public function destroy(LessonAsset $lessonAsset): JsonResponse
    {
        // Optionally delete files from storage
        $disk    = config('media.asset_disk', 'local');
        $storage = Storage::disk($disk);

        if ($lessonAsset->source_path && $storage->exists($lessonAsset->source_path)) {
            $storage->delete($lessonAsset->source_path);
        }

        if ($lessonAsset->manifest_path && $storage->exists($lessonAsset->manifest_path)) {
            $storage->delete($lessonAsset->manifest_path);
        }

        $lessonAsset->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function retranscode(LessonAsset $lessonAsset): JsonResponse
    {
        if (! $lessonAsset->source_path) {
            return response()->json([
                'message' => 'No source file available for transcoding',
            ], Response::HTTP_BAD_REQUEST);
        }

        $lessonAsset->update(['transcode_status' => 'pending']);

        TranscodeLesson::dispatch($lessonAsset->lesson_id);

        return response()->json([
            'message' => 'Transcoding job queued successfully',
            'asset'   => new LessonAssetResource($lessonAsset->fresh(['lesson'])),
        ], Response::HTTP_ACCEPTED);
    }

    public function lessonAsset(Lesson $lesson): JsonResponse
    {
        $asset = $lesson->asset;

        if (! $asset) {
            return response()->json(['message' => 'No asset found for this lesson'], Response::HTTP_NOT_FOUND);
        }

        $asset->load('lesson.module');

        return response()->json(['asset' => new LessonAssetResource($asset)]);
    }

    public function stats(): JsonResponse
    {
        $stats = [
            'total_assets'       => LessonAsset::count(),
            'ready'              => LessonAsset::where('transcode_status', 'ready')->count(),
            'pending'            => LessonAsset::where('transcode_status', 'pending')->count(),
            'processing'         => LessonAsset::where('transcode_status', 'processing')->count(),
            'failed'             => LessonAsset::where('transcode_status', 'failed')->count(),
            'total_duration_min' => round(LessonAsset::sum('duration_seconds') / 60, 1),
            'total_size_mb'      => LessonAsset::sum('file_size_mb'),
            'avg_duration_min'   => round(LessonAsset::avg('duration_seconds') / 60, 1),
            'total_segments'     => LessonAsset::sum('segment_count'),
        ];

        return response()->json($stats);
    }

    public function failedAssets(): AnonymousResourceCollection
    {
        $assets = LessonAsset::where('transcode_status', 'failed')
            ->with(['lesson:id,title,module_id', 'lesson.module:id,title'])
            ->orderBy('updated_at', 'desc')
            ->get();

        return LessonAssetResource::collection($assets);
    }

    public function pendingAssets(): AnonymousResourceCollection
    {
        $assets = LessonAsset::whereIn('transcode_status', ['pending', 'processing'])
            ->with(['lesson:id,title,module_id', 'lesson.module:id,title'])
            ->orderBy('created_at', 'asc')
            ->get();

        return LessonAssetResource::collection($assets);
    }
}
