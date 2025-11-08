<?php
namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\ModuleResource;
use App\Http\Resources\ModuleSummaryResource;
use App\Http\Resources\OfferResource;
use App\Http\Resources\RecentModuleResource;
use App\Models\Module;
use App\Models\StudentProgress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class ModuleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Module::query()
            ->where('is_published', true)
            ->orderBy('order_index')
            ->orderBy('title');

        if ($request->filled('level')) {
            $query->where('level', $request->string('level'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(fn(Builder $builder) => $builder
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('subtitle', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%"));
        }

        if ($request->filled('tag')) {
            $tags = collect(explode(',', $request->string('tag')))
                ->map(fn($tag) => mb_strtolower(trim($tag)))
                ->filter();

            foreach ($tags as $tag) {
                $query->whereJsonContains('tags', $tag);
            }
        }

        $includeLessons = $request->boolean('include_lessons');

        if ($includeLessons) {
            $query->with(['lessons' => fn($lessonQuery) => $lessonQuery
                    ->where('is_published', true)
                    ->orderBy('order_index')
                    ->with(['resources' => fn($resourceQuery) => $resourceQuery->orderBy('order_index')]),
            ]);
        }

        $modules = $query
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return $includeLessons
            ? ModuleResource::collection($modules)
            : ModuleSummaryResource::collection($modules);
    }

    public function show(Module $module): ModuleResource
    {
        abort_unless($module->is_published, 404);

        $module->load([
            'lessons' => fn($lessonQuery) => $lessonQuery
                ->where('is_published', true)
                ->orderBy('order_index')
                ->with([
                    'resources' => fn($resourceQuery) => $resourceQuery->orderBy('order_index'),
                ]),
            'offers'  => fn($offerQuery)  => $offerQuery
                ->with(['modules' => fn($offerModuleQuery) => $offerModuleQuery
                    ->orderBy('order_index')
                    ->orderBy('title')
                ])
                ->withCount('modules')
                ->orderBy('offer_type')
                ->orderBy('semester'),
        ]);

        return new ModuleResource($module);
    }

    public function offers(Module $module): AnonymousResourceCollection
    {
        abort_unless($module->is_published, 404);

        $offers = $module->offers()
            ->with(['modules' => fn($offerModuleQuery) => $offerModuleQuery
                ->orderBy('order_index')
                ->orderBy('title')
            ])
            ->withCount('modules')
            ->orderBy('offer_type')
            ->orderBy('semester')
            ->get();

        return OfferResource::collection($offers);
    }

    public function myModules(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $modules = Module::query()
            ->select('modules.*')
            ->join('enrollments', 'enrollments.module_id', '=', 'modules.id')
            ->where('enrollments.user_id', $user->id)
            ->where('enrollments.status', '!=', 'revoked')
            ->where('modules.is_published', true)
            ->orderByDesc('enrollments.enrolled_at')
            ->orderByDesc('enrollments.created_at')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ModuleSummaryResource::collection($modules);
    }

    public function recent(Request $request): JsonResponse | JsonResource
    {
        $user = $request->user();

        $recentProgress = StudentProgress::query()
            ->where('user_id', $user->id)
            ->with(['lesson.module'])
            ->orderByDesc('last_viewed_at')
            ->orderByDesc('updated_at')
            ->first();

        if ($recentProgress
            && $recentProgress->lesson
            && $recentProgress->lesson->module
            && $recentProgress->lesson->module->is_published) {
            return RecentModuleResource::make([
                'module'   => $recentProgress->lesson->module,
                'lesson'   => $recentProgress->lesson,
                'progress' => $recentProgress,
            ]);
        }

        $fallbackModule = Module::query()
            ->select('modules.*')
            ->join('enrollments', 'enrollments.module_id', '=', 'modules.id')
            ->where('enrollments.user_id', $user->id)
            ->where('enrollments.status', '!=', 'revoked')
            ->where('modules.is_published', true)
            ->orderByDesc('enrollments.enrolled_at')
            ->orderByDesc('enrollments.created_at')
            ->first();

        if (! $fallbackModule) {
            return response()->json(null, 204);
        }

        $latestLesson = $fallbackModule->lessons()
            ->where('is_published', true)
            ->orderBy('order_index')
            ->orderBy('id')
            ->first();

        return RecentModuleResource::make([
            'module'   => $fallbackModule,
            'lesson'   => $latestLesson,
            'progress' => null,
        ]);
    }
}
