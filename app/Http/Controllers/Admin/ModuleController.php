<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreModuleRequest;
use App\Http\Requests\Admin\UpdateModuleRequest;
use App\Http\Resources\ModuleResource;
use App\Models\Module;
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
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhere('subtitle', 'like', "%{$search}%"));
        }

        if ($request->filled('tag')) {
            $tags = collect(explode(',', $request->string('tag')))
                ->map(fn ($tag) => mb_strtolower(trim($tag)))
                ->filter()
                ->values();

            foreach ($tags as $tag) {
                $query->whereJsonContains('tags', $tag);
            }
        }

        if ($request->filled('is_published')) {
            $query->where('is_published', $request->boolean('is_published'));
        }

        $query->with(['lessons' => fn ($q) => $q->orderBy('order_index')]);

        $modules = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return ModuleResource::collection($modules);
    }

    public function store(StoreModuleRequest $request)
    {
        $data = $request->validated();

        $data['order_index'] = $data['order_index'] ?? $this->nextOrderIndex();
        $data['slug'] = $data['slug'] ?? SlugGenerator::generate('modules', $data['title']);
        $data['tags'] = $this->normaliseTags($data['tags'] ?? []);

        if (($data['is_published'] ?? false) && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        if (($data['is_published'] ?? null) === false) {
            $data['published_at'] = null;
        }

        $module = Module::create($data)->fresh([
            'lessons' => fn ($lessonQuery) => $lessonQuery
                ->orderBy('order_index')
                ->with(['resources' => fn ($resourceQuery) => $resourceQuery->orderBy('order_index')]),
        ]);

        return (new ModuleResource($module))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Module $module): ModuleResource
    {
        $module->load([
            'lessons' => fn ($lessonQuery) => $lessonQuery
                ->orderBy('order_index')
                ->with([
                    'resources' => fn ($resourceQuery) => $resourceQuery->orderBy('order_index'),
                ]),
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

        $module->update($data);

        return new ModuleResource($module->fresh([
            'lessons' => fn ($lessonQuery) => $lessonQuery
                ->orderBy('order_index')
                ->with(['resources' => fn ($resourceQuery) => $resourceQuery->orderBy('order_index')]),
        ]));
    }

    public function destroy(Module $module): JsonResponse
    {
        $module->delete();

        return response()->noContent();
    }

    private function nextOrderIndex(): int
    {
        return (int) Module::query()->max('order_index') + 1;
    }

    private function normaliseTags(array $tags): array
    {
        $normalised = collect($tags)
            ->filter()
            ->map(fn ($tag) => mb_strtolower(trim((string) $tag)))
            ->unique()
            ->values()
            ->all();

        return $normalised;
    }
}
