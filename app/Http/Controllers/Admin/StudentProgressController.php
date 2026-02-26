<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\StudentProgressResource;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\StudentProgress;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class StudentProgressController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = StudentProgress::query()
            ->with([
                'user:id,full_name,email',
                'lesson:id,title,module_id,duration_minutes',
                'lesson.module:id,title',
            ])
            ->orderBy('updated_at', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('lesson_id')) {
            $query->where('lesson_id', $request->integer('lesson_id'));
        }

        if ($request->filled('module_id')) {
            $query->whereHas('lesson', fn($q) => $q->where('module_id', $request->integer('module_id')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->whereHas('user', fn($q) => $q
                    ->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
            );
        }

        $progress = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return StudentProgressResource::collection($progress);
    }

    public function show(StudentProgress $studentProgress): StudentProgressResource
    {
        $studentProgress->load(['user', 'lesson.module']);

        return new StudentProgressResource($studentProgress);
    }

    public function update(Request $request, StudentProgress $studentProgress): JsonResponse
    {
        $validated = $request->validate([
            'watched_seconds' => 'integer|min:0',
            'status'          => 'string|in:not_started,in_progress,completed',
            'last_viewed_at'  => 'nullable|date',
        ]);

        $studentProgress->update($validated);
        $studentProgress->load(['user', 'lesson.module']);

        return response()->json(['progress' => new StudentProgressResource($studentProgress->fresh())]);
    }

    public function destroy(StudentProgress $studentProgress): JsonResponse
    {
        $studentProgress->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function userProgress(User $user, Request $request): AnonymousResourceCollection
    {
        $query = $user->lessonProgress()
            ->with(['lesson:id,title,module_id,duration_minutes', 'lesson.module:id,title'])
            ->orderBy('updated_at', 'desc');

        if ($request->filled('module_id')) {
            $query->whereHas('lesson', fn($q) => $q->where('module_id', $request->integer('module_id')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return StudentProgressResource::collection($query->get());
    }

    public function lessonProgress(Lesson $lesson): AnonymousResourceCollection
    {
        $progress = $lesson->progressRecords()
            ->with('user:id,full_name,email')
            ->orderBy('updated_at', 'desc')
            ->get();

        return StudentProgressResource::collection($progress);
    }

    public function moduleProgress(Module $module): JsonResponse
    {
        $lessons = $module->lessons()->with('progressRecords')->get();

        $progressData = $lessons->map(function ($lesson) {
            $records = $lesson->progressRecords;
            return [
                'lesson_id'       => $lesson->id,
                'lesson_title'    => $lesson->title,
                'total_students'  => $records->count(),
                'completed'       => $records->where('status', 'completed')->count(),
                'in_progress'     => $records->where('status', 'in_progress')->count(),
                'not_started'     => $records->where('status', 'not_started')->count(),
                'avg_watched_pct' => $lesson->duration_minutes > 0
                    ? round($records->avg('watched_seconds') / ($lesson->duration_minutes * 60) * 100, 1)
                    : 0,
            ];
        });

        $totals = [
            'total_lessons'     => $lessons->count(),
            'total_records'     => $progressData->sum('total_students'),
            'total_completed'   => $progressData->sum('completed'),
            'total_in_progress' => $progressData->sum('in_progress'),
        ];

        return response()->json([
            'module'  => ['id' => $module->id, 'title' => $module->title],
            'lessons' => $progressData,
            'totals'  => $totals,
        ]);
    }

    public function resetProgress(User $user, Module $module): JsonResponse
    {
        $lessonIds = $module->lessons()->pluck('id');

        $deleted = StudentProgress::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessonIds)
            ->delete();

        return response()->json([
            'message' => "Reset progress for {$deleted} lessons",
            'deleted' => $deleted,
        ]);
    }

    public function stats(): JsonResponse
    {
        $stats = [
            'total_records'    => StudentProgress::count(),
            'completed'        => StudentProgress::where('status', 'completed')->count(),
            'in_progress'      => StudentProgress::where('status', 'in_progress')->count(),
            'not_started'      => StudentProgress::where('status', 'not_started')->count(),
            'active_today'     => StudentProgress::where('last_viewed_at', '>=', now()->startOfDay())->count(),
            'active_this_week' => StudentProgress::where('last_viewed_at', '>=', now()->startOfWeek())->count(),
        ];

        return response()->json($stats);
    }
}
