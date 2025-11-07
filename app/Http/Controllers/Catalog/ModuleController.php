<?php
namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\ModuleResource;
use App\Models\Module;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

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

        $query->with(['lessons' => fn($lessonQuery) => $lessonQuery
                ->where('is_published', true)
                ->orderBy('order_index')
                ->with(['resources' => fn($resourceQuery) => $resourceQuery->orderBy('order_index')]),
        ]);

        $modules = $query
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ModuleResource::collection($modules);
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
        ]);

        return new ModuleResource($module);
    }
}
