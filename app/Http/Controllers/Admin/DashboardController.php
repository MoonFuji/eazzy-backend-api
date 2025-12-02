<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonAsset;
use App\Models\Module;
use App\Models\Payment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentDownload;
use App\Models\StudentProgress;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $stats = [
            'users'       => [
                'total'      => User::count(),
                'students'   => User::where('role', User::ROLE_STUDENT)->count(),
                'professors' => User::where('role', User::ROLE_PROFESSOR)->count(),
                'admins'     => User::where('role', User::ROLE_ADMIN)->count(),
                'active'     => User::where('is_active', true)->count(),
                'verified'   => User::whereNotNull('email_verified_at')->count(),
                'new_today'  => User::where('created_at', '>=', now()->startOfDay())->count(),
                'new_week'   => User::where('created_at', '>=', now()->startOfWeek())->count(),
            ],
            'content'     => [
                'modules'           => Module::count(),
                'published_modules' => Module::where('is_published', true)->count(),
                'lessons'           => Lesson::count(),
                'published_lessons' => Lesson::where('is_published', true)->count(),
                'quizzes'           => Quiz::count(),
                'published_quizzes' => Quiz::where('is_published', true)->count(),
            ],
            'enrollments' => [
                'total'     => Enrollment::count(),
                'active'    => Enrollment::where('status', 'active')->count(),
                'new_today' => Enrollment::where('created_at', '>=', now()->startOfDay())->count(),
                'new_week'  => Enrollment::where('created_at', '>=', now()->startOfWeek())->count(),
            ],
            'payments'    => [
                'total_count'   => Payment::count(),
                'paid_count'    => Payment::where('status', 'paid')->count(),
                'total_revenue' => Payment::where('status', 'paid')->sum('amount_cents'),
                'revenue_today' => Payment::where('status', 'paid')
                    ->where('created_at', '>=', now()->startOfDay())
                    ->sum('amount_cents'),
                'revenue_week'  => Payment::where('status', 'paid')
                    ->where('created_at', '>=', now()->startOfWeek())
                    ->sum('amount_cents'),
                'revenue_month' => Payment::where('status', 'paid')
                    ->where('created_at', '>=', now()->startOfMonth())
                    ->sum('amount_cents'),
            ],
            'engagement'  => [
                'active_sessions'     => DeviceSession::where('status', 'active')->count(),
                'sessions_today'      => DeviceSession::where('last_seen_at', '>=', now()->startOfDay())->count(),
                'progress_records'    => StudentProgress::count(),
                'completed_lessons'   => StudentProgress::where('status', 'completed')->count(),
                'quiz_attempts'       => QuizAttempt::count(),
                'quiz_attempts_today' => QuizAttempt::where('created_at', '>=', now()->startOfDay())->count(),
            ],
            'downloads'   => [
                'total'   => StudentDownload::count(),
                'active'  => StudentDownload::whereNull('revoked_at')->count(),
                'revoked' => StudentDownload::whereNotNull('revoked_at')->count(),
                'today'   => StudentDownload::where('downloaded_at', '>=', now()->startOfDay())->count(),
            ],
            'assets'      => [
                'total'      => LessonAsset::count(),
                'ready'      => LessonAsset::where('transcode_status', 'ready')->count(),
                'pending'    => LessonAsset::where('transcode_status', 'pending')->count(),
                'processing' => LessonAsset::where('transcode_status', 'processing')->count(),
                'failed'     => LessonAsset::where('transcode_status', 'failed')->count(),
            ],
        ];

        return response()->json($stats);
    }

    public function recentActivity(Request $request): JsonResponse
    {
        $limit = $request->integer('limit', 20);

        $recentUsers = User::orderBy('created_at', 'desc')
            ->limit($limit)
            ->get(['id', 'full_name', 'email', 'role', 'created_at']);

        $recentEnrollments = Enrollment::with(['user:id,full_name,email', 'module:id,title'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        $recentPayments = Payment::with(['user:id,full_name,email', 'offer:id,name'])
            ->where('status', 'paid')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        $recentQuizAttempts = QuizAttempt::with(['student:id,full_name,email', 'quiz:id,title'])
            ->where('status', 'graded')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'recent_users'         => $recentUsers,
            'recent_enrollments'   => $recentEnrollments,
            'recent_payments'      => $recentPayments,
            'recent_quiz_attempts' => $recentQuizAttempts,
        ]);
    }

    public function trends(Request $request): JsonResponse
    {
        $days      = $request->integer('days', 30);
        $startDate = now()->subDays($days)->startOfDay();

        $usersByDay = User::where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        $enrollmentsByDay = Enrollment::where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        $revenueByDay = Payment::where('status', 'paid')
            ->where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, SUM(amount_cents) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total', 'date');

        $quizAttemptsByDay = QuizAttempt::where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        // Fill in missing dates with zeros
        $dates = collect();
        for ($i = 0; $i <= $days; $i++) {
            $date = now()->subDays($days - $i)->format('Y-m-d');
            $dates->put($date, [
                'date'          => $date,
                'users'         => $usersByDay[$date] ?? 0,
                'enrollments'   => $enrollmentsByDay[$date] ?? 0,
                'revenue'       => $revenueByDay[$date] ?? 0,
                'quiz_attempts' => $quizAttemptsByDay[$date] ?? 0,
            ]);
        }

        return response()->json([
            'period' => [
                'from' => $startDate->toDateString(),
                'to'   => now()->toDateString(),
                'days' => $days,
            ],
            'trends' => $dates->values(),
        ]);
    }

    public function topContent(): JsonResponse
    {
        $topModules = Module::withCount('enrollments')
            ->orderByDesc('enrollments_count')
            ->limit(10)
            ->get(['id', 'title', 'slug', 'enrollments_count']);

        $topLessons = Lesson::withCount('progressRecords')
            ->orderByDesc('progress_records_count')
            ->limit(10)
            ->get(['id', 'title', 'module_id', 'progress_records_count']);

        $topQuizzes = Quiz::withCount('attempts')
            ->orderByDesc('attempts_count')
            ->limit(10)
            ->get(['id', 'title', 'lesson_id', 'attempts_count']);

        return response()->json([
            'top_modules' => $topModules,
            'top_lessons' => $topLessons,
            'top_quizzes' => $topQuizzes,
        ]);
    }
}
