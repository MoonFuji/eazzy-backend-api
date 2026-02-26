<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\StudentDownloadResource;
use App\Models\Lesson;
use App\Models\StudentDownload;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class StudentDownloadController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = StudentDownload::query()
            ->with([
                'user:id,full_name,email',
                'lesson:id,title,module_id',
                'lesson.module:id,title',
            ])
            ->orderBy('created_at', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('lesson_id')) {
            $query->where('lesson_id', $request->integer('lesson_id'));
        }

        if ($request->filled('revoked')) {
            if ($request->boolean('revoked')) {
                $query->whereNotNull('revoked_at');
            } else {
                $query->whereNull('revoked_at');
            }
        }

        if ($request->filled('expired')) {
            if ($request->boolean('expired')) {
                $query->where('license_expires_at', '<', now());
            } else {
                $query->where(fn($q) => $q->whereNull('license_expires_at')->orWhere('license_expires_at', '>=', now()));
            }
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(fn($q) => $q
                    ->where('device_id', 'like', "%{$search}%")
                    ->orWhereHas('user', fn($uq) => $uq
                            ->where('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                    )
            );
        }

        $downloads = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return StudentDownloadResource::collection($downloads);
    }

    public function show(StudentDownload $studentDownload): StudentDownloadResource
    {
        $studentDownload->load(['user', 'lesson.module']);

        return new StudentDownloadResource($studentDownload);
    }

    public function revoke(Request $request, StudentDownload $studentDownload): JsonResponse
    {
        if ($studentDownload->isRevoked()) {
            return response()->json(['message' => 'Download already revoked'], Response::HTTP_CONFLICT);
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $studentDownload->update([
            'revoked_at'        => now(),
            'revocation_reason' => $validated['reason'] ?? 'Revoked by admin',
        ]);

        return response()->json([
            'message'  => 'Download revoked successfully',
            'download' => new StudentDownloadResource($studentDownload->fresh(['user', 'lesson'])),
        ]);
    }

    public function bulkRevoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'download_ids'   => 'required|array',
            'download_ids.*' => 'integer|exists:student_downloads,id',
            'reason'         => 'nullable|string|max:500',
        ]);

        $count = StudentDownload::whereIn('id', $validated['download_ids'])
            ->whereNull('revoked_at')
            ->update([
                'revoked_at'        => now(),
                'revocation_reason' => $validated['reason'] ?? 'Bulk revoked by admin',
            ]);

        return response()->json([
            'message' => "Revoked {$count} downloads",
            'revoked' => $count,
        ]);
    }

    public function userDownloads(User $user): AnonymousResourceCollection
    {
        $downloads = $user->studentDownloads()
            ->with(['lesson:id,title,module_id', 'lesson.module:id,title'])
            ->orderBy('created_at', 'desc')
            ->get();

        return StudentDownloadResource::collection($downloads);
    }

    public function revokeUserDownloads(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $count = $user->studentDownloads()
            ->whereNull('revoked_at')
            ->update([
                'revoked_at'        => now(),
                'revocation_reason' => $validated['reason'] ?? 'All downloads revoked by admin',
            ]);

        return response()->json([
            'message' => "Revoked {$count} downloads for user",
            'revoked' => $count,
        ]);
    }

    public function lessonDownloads(Lesson $lesson): AnonymousResourceCollection
    {
        $downloads = $lesson->studentDownloads()
            ->with('user:id,full_name,email')
            ->orderBy('created_at', 'desc')
            ->get();

        return StudentDownloadResource::collection($downloads);
    }

    public function destroy(StudentDownload $studentDownload): JsonResponse
    {
        $studentDownload->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function stats(): JsonResponse
    {
        $stats = [
            'total_downloads'      => StudentDownload::count(),
            'active_downloads'     => StudentDownload::whereNull('revoked_at')
                ->where(fn($q) => $q->whereNull('license_expires_at')->orWhere('license_expires_at', '>=', now()))
                ->count(),
            'revoked_downloads'    => StudentDownload::whereNotNull('revoked_at')->count(),
            'expired_licenses'     => StudentDownload::whereNull('revoked_at')
                ->where('license_expires_at', '<', now())
                ->count(),
            'downloads_today'      => StudentDownload::where('downloaded_at', '>=', now()->startOfDay())->count(),
            'downloads_this_week'  => StudentDownload::where('downloaded_at', '>=', now()->startOfWeek())->count(),
            'downloads_this_month' => StudentDownload::where('downloaded_at', '>=', now()->startOfMonth())->count(),
            'unique_users'         => StudentDownload::distinct('user_id')->count('user_id'),
            'unique_lessons'       => StudentDownload::distinct('lesson_id')->count('lesson_id'),
        ];

        return response()->json($stats);
    }
}
