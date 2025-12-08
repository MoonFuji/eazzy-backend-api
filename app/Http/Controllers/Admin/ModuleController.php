<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreModuleRequest;
use App\Http\Requests\Admin\UpdateModuleRequest;
use App\Http\Resources\ModuleResource;
use App\Models\Module;
use App\Models\Offer;
use App\Support\SlugGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class ModuleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Module::query()->orderBy('order_index')->orderBy('title');

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(fn($q) => $q->where('title', 'like', "%{$search}%")
                    ->orWhere('subtitle', 'like', "%{$search}%"));
        }

        if ($request->filled('tag')) {
            $tags = collect(explode(',', $request->string('tag')))
                ->map(fn($tag) => mb_strtolower(trim($tag)))
                ->filter()
                ->values();

            foreach ($tags as $tag) {
                $query->whereJsonContains('tags', $tag);
            }
        }

        if ($request->filled('is_published')) {
            $query->where('is_published', $request->boolean('is_published'));
        }

        $query->with([
            'lessons' => fn($q) => $q->orderBy('order_index'),
            'offers',
        ]);

        $modules = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return ModuleResource::collection($modules);
    }

    public function store(StoreModuleRequest $request)
    {
        $data = $request->validated();

        $data['order_index'] = $data['order_index'] ?? $this->nextOrderIndex();
        $data['slug']        = $data['slug'] ?? SlugGenerator::generate('modules', $data['title']);
        $data['tags']        = $this->normaliseTags($data['tags'] ?? []);

        if (($data['is_published'] ?? false) && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        if (($data['is_published'] ?? null) === false) {
            $data['published_at'] = null;
        }

        $offerIdsProvided = array_key_exists('offer_ids', $data);
        $offerIds         = $offerIdsProvided ? ($data['offer_ids'] ?? []) : null;
        unset($data['offer_ids']);

        $module = Module::create($data);

        $this->syncModuleOffers($module, $offerIdsProvided ? $offerIds : null);

        $module->load([
            'lessons' => fn($lessonQuery) => $lessonQuery
                ->orderBy('order_index')
                ->with(['resources' => fn($resourceQuery) => $resourceQuery->orderBy('order_index')]),
            'offers',
        ]);

        return (new ModuleResource($module))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Module $module): ModuleResource
    {
        $module->load([
            'lessons' => fn($lessonQuery) => $lessonQuery
                ->orderBy('order_index')
                ->with([
                    'resources' => fn($resourceQuery) => $resourceQuery->orderBy('order_index'),
                ]),
            'offers',
        ]);

        return new ModuleResource($module);
    }

    public function update(UpdateModuleRequest $request, Module $module): ModuleResource
    {
        $data = $request->validated();

        if (array_key_exists('tags', $data)) {
            $data['tags'] = $this->normaliseTags($data['tags'] ?? []);
        }

        if (array_key_exists('is_published', $data)) {
            if ($data['is_published'] && empty($data['published_at'])) {
                $data['published_at'] = now();
            }

            if (! $data['is_published']) {
                $data['published_at'] = null;
            }
        }

        if (isset($data['order_index']) === false && $module->order_index === null) {
            $data['order_index'] = $this->nextOrderIndex();
        }

        $offerIdsProvided = array_key_exists('offer_ids', $data);
        $offerIds         = $offerIdsProvided ? ($data['offer_ids'] ?? []) : null;
        unset($data['offer_ids']);

        $module->update($data);

        $levelChanged    = $module->wasChanged('level');
        $semesterChanged = $module->wasChanged('semester');

        if ($offerIdsProvided) {
            $module->offers()->sync($offerIds);
        } elseif ($levelChanged || $semesterChanged || $module->offers()->count() === 0) {
            $this->syncModuleOffers($module);
        }

        return new ModuleResource($module->fresh([
            'lessons' => fn($lessonQuery) => $lessonQuery
                ->orderBy('order_index')
                ->with(['resources' => fn($resourceQuery) => $resourceQuery->orderBy('order_index')]),
            'offers',
        ]));
    }

    public function destroy(Module $module): JsonResponse
    {
        $module->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    private function nextOrderIndex(): int
    {
        return (int) Module::query()->max('order_index') + 1;
    }

    private function normaliseTags(array $tags): array
    {
        $normalised = collect($tags)
            ->filter()
            ->map(fn($tag) => mb_strtolower(trim((string) $tag)))
            ->unique()
            ->values()
            ->all();

        return $normalised;
    }

    private function syncModuleOffers(Module $module, ?array $offerIds = null): void
    {
        if (is_array($offerIds)) {
            $module->offers()->sync($offerIds);

            return;
        }

        $level    = $module->level;
        $semester = $module->semester;

        if (! $level || ! $semester) {
            return;
        }

        $levelLabel    = ucfirst(str_replace('_', ' ', $level));
        $semesterLabel = ucfirst($semester);

        $semesterOffer = Offer::firstOrCreate(
            [
                'level'      => $level,
                'offer_type' => Offer::TYPE_SEMESTER,
                'semester'   => $semester,
            ],
            [
                'name'        => sprintf('%s - %s Semester', $levelLabel, $semesterLabel),
                'price_cents' => 0,
            ]
        );

        $annualOffer = Offer::firstOrCreate(
            [
                'level'      => $level,
                'offer_type' => Offer::TYPE_ANNUAL,
            ],
            [
                'name'        => sprintf('%s - Annual', $levelLabel),
                'price_cents' => 0,
            ]
        );

        $module->offers()->sync([$semesterOffer->id, $annualOffer->id]);
    }
}
