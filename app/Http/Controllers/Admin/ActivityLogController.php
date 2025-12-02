<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ActivityLogResource;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class ActivityLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = ActivityLog::query()
            ->with('user:id,full_name,email')
            ->orderBy('created_at', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }

        if ($request->filled('subject_type')) {
            $query->where('subject_type', $request->string('subject_type'));
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        if ($request->filled('from_date')) {
            $query->where('created_at', '>=', Carbon::parse($request->string('from_date'))->startOfDay());
        }

        if ($request->filled('to_date')) {
            $query->where('created_at', '<=', Carbon::parse($request->string('to_date'))->endOfDay());
        }

        if ($request->filled('ip')) {
            $query->where('ip', $request->string('ip'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(fn($q) => $q
                    ->where('action', 'like', "%{$search}%")
                    ->orWhere('ip', 'like', "%{$search}%")
                    ->orWhereHas('user', fn($uq) => $uq
                            ->where('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                    )
            );
        }

        $logs = $query->paginate($request->integer('per_page', 25))->withQueryString();

        return ActivityLogResource::collection($logs);
    }

    public function show(ActivityLog $activityLog): ActivityLogResource
    {
        $activityLog->load('user');

        return new ActivityLogResource($activityLog);
    }

    public function userLogs(User $user, Request $request): AnonymousResourceCollection
    {
        $query = $user->activityLogs()->orderBy('created_at', 'desc');

        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }

        if ($request->filled('from_date')) {
            $query->where('created_at', '>=', Carbon::parse($request->string('from_date'))->startOfDay());
        }

        if ($request->filled('to_date')) {
            $query->where('created_at', '<=', Carbon::parse($request->string('to_date'))->endOfDay());
        }

        $logs = $query->paginate($request->integer('per_page', 25))->withQueryString();

        return ActivityLogResource::collection($logs);
    }

    public function actions(): JsonResponse
    {
        $actions = ActivityLog::distinct()
            ->pluck('action')
            ->sort()
            ->values();

        return response()->json(['actions' => $actions]);
    }

    public function subjectTypes(): JsonResponse
    {
        $types = ActivityLog::distinct()
            ->whereNotNull('subject_type')
            ->pluck('subject_type')
            ->sort()
            ->values();

        return response()->json(['subject_types' => $types]);
    }

    public function stats(Request $request): JsonResponse
    {
        $fromDate = $request->filled('from_date')
            ? Carbon::parse($request->string('from_date'))->startOfDay()
            : now()->subDays(30)->startOfDay();

        $toDate = $request->filled('to_date')
            ? Carbon::parse($request->string('to_date'))->endOfDay()
            : now()->endOfDay();

        $stats = [
            'total_logs'   => ActivityLog::whereBetween('created_at', [$fromDate, $toDate])->count(),
            'unique_users' => ActivityLog::whereBetween('created_at', [$fromDate, $toDate])
                ->distinct('user_id')
                ->count('user_id'),
            'by_action'    => ActivityLog::whereBetween('created_at', [$fromDate, $toDate])
                ->selectRaw('action, COUNT(*) as count')
                ->groupBy('action')
                ->orderByDesc('count')
                ->limit(20)
                ->get(),
            'by_day'       => ActivityLog::whereBetween('created_at', [$fromDate, $toDate])
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('date')
                ->orderBy('date')
                ->get(),
            'period'       => [
                'from' => $fromDate->toDateString(),
                'to'   => $toDate->toDateString(),
            ],
        ];

        return response()->json($stats);
    }
}
