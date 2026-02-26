<?php
namespace App\Http\Controllers\Professor;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Module;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * Get professor dashboard summary statistics.
     */
    public function summary(Request $request): JsonResponse
    {
        $professor = $request->user();
        $moduleIds = $professor->modules()->pluck('id');

        // Total enrolled students across all professor's modules
        $totalStudents = Enrollment::whereIn('module_id', $moduleIds)
            ->where('status', 'active')
            ->distinct('user_id')
            ->count('user_id');

        // New students this month
        $newStudentsThisMonth = Enrollment::whereIn('module_id', $moduleIds)
            ->where('status', 'active')
            ->where('created_at', '>=', now()->startOfMonth())
            ->distinct('user_id')
            ->count('user_id');

        // Revenue calculations (from payments linked to offers containing professor's modules)
        $revenueQuery = Payment::where('status', 'paid')
            ->whereHas('offer.modules', function ($query) use ($moduleIds) {
                $query->whereIn('modules.id', $moduleIds);
            });

        $totalRevenue     = (clone $revenueQuery)->sum('amount_cents');
        $revenueThisMonth = (clone $revenueQuery)
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('amount_cents');
        $revenueLastMonth = (clone $revenueQuery)
            ->whereBetween('paid_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth(),
            ])
            ->sum('amount_cents');

        // Module stats
        $moduleStats = [
            'total'     => $professor->modules()->count(),
            'published' => $professor->modules()->where('is_published', true)->count(),
        ];

        return response()->json([
            'students' => [
                'total'          => $totalStudents,
                'new_this_month' => $newStudentsThisMonth,
            ],
            'revenue'  => [
                'total_cents'      => $totalRevenue,
                'this_month_cents' => $revenueThisMonth,
                'last_month_cents' => $revenueLastMonth,
            ],
            'modules'  => $moduleStats,
        ]);
    }

    /**
     * Get monthly revenue breakdown for the professor.
     */
    public function monthlyRevenue(Request $request): JsonResponse
    {
        $request->validate([
            'months' => 'integer|min:1|max:24',
            'year'   => 'integer|min:2020|max:2100',
        ]);

        $professor = $request->user();
        $moduleIds = $professor->modules()->pluck('id');
        $months    = $request->integer('months', 12);
        $year      = $request->integer('year', now()->year);

        // Get monthly revenue for the specified period
        $startDate = Carbon::create($year, 1, 1)->startOfYear();
        $endDate   = $startDate->copy()->endOfYear();

        $monthlyRevenue = Payment::where('status', 'paid')
            ->whereHas('offer.modules', function ($query) use ($moduleIds) {
                $query->whereIn('modules.id', $moduleIds);
            })
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->selectRaw('YEAR(paid_at) as year, MONTH(paid_at) as month, SUM(amount_cents) as total_cents, COUNT(*) as payment_count')
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        // Fill in missing months with zeros
        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $found = $monthlyRevenue->first(function ($item) use ($year, $m) {
                return $item->year == $year && $item->month == $m;
            });

            $result[] = [
                'year'          => $year,
                'month'         => $m,
                'month_name'    => Carbon::create($year, $m, 1)->format('F'),
                'total_cents'   => $found ? (int) $found->total_cents : 0,
                'payment_count' => $found ? (int) $found->payment_count : 0,
            ];
        }

        // Calculate totals
        $totalRevenue  = collect($result)->sum('total_cents');
        $totalPayments = collect($result)->sum('payment_count');

        return response()->json([
            'year'              => $year,
            'monthly_breakdown' => $result,
            'totals'            => [
                'revenue_cents' => $totalRevenue,
                'payment_count' => $totalPayments,
            ],
        ]);
    }

    /**
     * Get enrollment statistics per module.
     */
    public function enrollmentStats(Request $request): JsonResponse
    {
        $professor = $request->user();

        $modules = $professor->modules()
            ->withCount([
                'enrollments as total_enrollments'          => function ($query) {
                    $query->where('status', 'active');
                },
                'enrollments as new_enrollments_this_month' => function ($query) {
                    $query->where('status', 'active')
                        ->where('created_at', '>=', now()->startOfMonth());
                },
                'enrollments as new_enrollments_this_week'  => function ($query) {
                    $query->where('status', 'active')
                        ->where('created_at', '>=', now()->startOfWeek());
                },
            ])
            ->get(['id', 'title', 'slug', 'thumbnail_url', 'is_published', 'level', 'semester']);

        $totalEnrollments  = $modules->sum('total_enrollments');
        $totalNewThisMonth = $modules->sum('new_enrollments_this_month');

        return response()->json([
            'modules' => $modules->map(function ($module) {
                return [
                    'id'                         => $module->id,
                    'title'                      => $module->title,
                    'slug'                       => $module->slug,
                    'thumbnail_url'              => $module->thumbnail_url,
                    'is_published'               => $module->is_published,
                    'level'                      => $module->level,
                    'semester'                   => $module->semester,
                    'total_enrollments'          => $module->total_enrollments,
                    'new_enrollments_this_month' => $module->new_enrollments_this_month,
                    'new_enrollments_this_week'  => $module->new_enrollments_this_week,
                ];
            }),
            'totals'  => [
                'total_enrollments' => $totalEnrollments,
                'new_this_month'    => $totalNewThisMonth,
            ],
        ]);
    }

    /**
     * Get the list of modules belonging to the professor.
     */
    public function modules(Request $request): JsonResponse
    {
        $request->validate([
            'is_published' => 'boolean',
            'level'        => 'string|max:50',
            'search'       => 'string|max:100',
            'per_page'     => 'integer|min:1|max:100',
        ]);

        $professor = $request->user();

        $query = $professor->modules()
            ->withCount(['lessons', 'enrollments'])
            ->with(['lessons:id,module_id,title,is_published,order_index']);

        // Apply filters
        if ($request->has('is_published')) {
            $query->where('is_published', $request->boolean('is_published'));
        }

        if ($request->filled('level')) {
            $query->where('level', $request->input('level'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('subtitle', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $modules = $query->orderBy('order_index')
            ->orderBy('created_at', 'desc')
            ->paginate($request->integer('per_page', 15));

        return response()->json($modules);
    }

    /**
     * Get details of a specific module belonging to the professor.
     */
    public function showModule(Request $request, Module $module): JsonResponse
    {
        $professor = $request->user();

        // Ensure the module belongs to the professor
        if ($module->professor_id !== $professor->id) {
            return response()->json(['message' => 'Module not found.'], 404);
        }

        $module->loadCount(['lessons', 'enrollments']);
        $module->load([
            'lessons' => function ($query) {
                $query->orderBy('order_index')
                    ->withCount('progressRecords');
            },
            'offers:id,name,price_cents,level,offer_type,semester',
        ]);

        // Get enrollment trend for the last 30 days
        $enrollmentTrend = Enrollment::where('module_id', $module->id)
            ->where('status', 'active')
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        return response()->json([
            'module'           => $module,
            'enrollment_trend' => $enrollmentTrend,
        ]);
    }
}
