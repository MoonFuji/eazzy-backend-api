<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\DeviceSessionResource;
use App\Models\DeviceSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class DeviceSessionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = DeviceSession::query()
            ->with('user:id,full_name,email')
            ->orderBy('last_seen_at', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('device_id')) {
            $query->where('device_id', $request->string('device_id'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(fn($q) => $q
                    ->where('device_name', 'like', "%{$search}%")
                    ->where('device_id', 'like', "%{$search}%")
                    ->orWhereHas('user', fn($uq) => $uq
                            ->where('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                    )
            );
        }

        // Filter inactive sessions (not seen for X days)
        if ($request->filled('inactive_days')) {
            $days = $request->integer('inactive_days');
            $query->where('last_seen_at', '<', now()->subDays($days));
        }

        $sessions = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return DeviceSessionResource::collection($sessions);
    }

    public function show(DeviceSession $deviceSession): DeviceSessionResource
    {
        $deviceSession->load('user');

        return new DeviceSessionResource($deviceSession);
    }

    public function revoke(DeviceSession $deviceSession): JsonResponse
    {
        $deviceSession->update(['status' => DeviceSession::STATUS_REVOKED]);

        // Also delete the associated token if exists
        if ($deviceSession->token_id) {
            $deviceSession->personalAccessToken?->delete();
        }

        return response()->json([
            'message' => 'Session revoked successfully',
            'session' => new DeviceSessionResource($deviceSession->fresh()),
        ]);
    }

    public function bulkRevoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_ids'   => 'required|array',
            'session_ids.*' => 'integer|exists:device_sessions,id',
        ]);

        $count = DeviceSession::whereIn('id', $validated['session_ids'])
            ->update(['status' => DeviceSession::STATUS_REVOKED]);

        return response()->json([
            'message' => "Revoked {$count} sessions",
            'revoked' => $count,
        ]);
    }

    public function userSessions(User $user): AnonymousResourceCollection
    {
        $sessions = $user->deviceSessions()
            ->orderBy('last_seen_at', 'desc')
            ->get();

        return DeviceSessionResource::collection($sessions);
    }

    public function revokeUserSessions(User $user): JsonResponse
    {
        $count = $user->deviceSessions()->update(['status' => DeviceSession::STATUS_REVOKED]);
        $user->tokens()->delete();

        return response()->json([
            'message' => "Revoked {$count} sessions for user",
            'revoked' => $count,
        ]);
    }

    public function destroy(DeviceSession $deviceSession): JsonResponse
    {
        // Delete the associated token if exists
        if ($deviceSession->token_id) {
            $deviceSession->personalAccessToken?->delete();
        }

        $deviceSession->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function stats(): JsonResponse
    {
        $stats = [
            'total_sessions'   => DeviceSession::count(),
            'active_sessions'  => DeviceSession::where('status', DeviceSession::STATUS_ACTIVE)->count(),
            'revoked_sessions' => DeviceSession::where('status', DeviceSession::STATUS_REVOKED)->count(),
            'active_today'     => DeviceSession::where('status', DeviceSession::STATUS_ACTIVE)
                ->where('last_seen_at', '>=', now()->startOfDay())
                ->count(),
            'active_this_week' => DeviceSession::where('status', DeviceSession::STATUS_ACTIVE)
                ->where('last_seen_at', '>=', now()->startOfWeek())
                ->count(),
            'inactive_30_days' => DeviceSession::where('status', DeviceSession::STATUS_ACTIVE)
                ->where('last_seen_at', '<', now()->subDays(30))
                ->count(),
        ];

        return response()->json($stats);
    }
}
