<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OfferResource;
use App\Models\Offer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class OfferController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Offer::query()->orderBy('level')->orderBy('offer_type');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->string('search') . '%');
        }

        if ($request->filled('level')) {
            $query->where('level', $request->string('level'));
        }

        if ($request->filled('offer_type')) {
            $query->where('offer_type', $request->string('offer_type'));
        }

        if ($request->filled('semester')) {
            $query->where('semester', $request->string('semester'));
        }

        $query->withCount('modules');
        $query->with('modules:id,title,slug');

        $offers = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return OfferResource::collection($offers);
    }

    public function show(Offer $offer): OfferResource
    {
        $offer->loadCount('modules');
        $offer->load('modules');

        return new OfferResource($offer);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'level'        => 'required|string|max:50',
            'offer_type'   => ['required', Rule::in([Offer::TYPE_SEMESTER, Offer::TYPE_ANNUAL])],
            'semester'     => ['nullable', Rule::in([Offer::SEMESTER_FIRST, Offer::SEMESTER_SECOND])],
            'price_cents'  => 'required|integer|min:0',
            'module_ids'   => 'array',
            'module_ids.*' => 'integer|exists:modules,id',
        ]);

        $moduleIds = $validated['module_ids'] ?? [];
        unset($validated['module_ids']);

        $offer = Offer::create($validated);

        if (! empty($moduleIds)) {
            $offer->modules()->sync($moduleIds);
        }

        $offer->load('modules');

        return response()->json(['offer' => new OfferResource($offer)], Response::HTTP_CREATED);
    }

    public function update(Request $request, Offer $offer): JsonResponse
    {
        $validated = $request->validate([
            'name'         => 'string|max:255',
            'level'        => 'string|max:50',
            'offer_type'   => [Rule::in([Offer::TYPE_SEMESTER, Offer::TYPE_ANNUAL])],
            'semester'     => ['nullable', Rule::in([Offer::SEMESTER_FIRST, Offer::SEMESTER_SECOND])],
            'price_cents'  => 'integer|min:0',
            'module_ids'   => 'array',
            'module_ids.*' => 'integer|exists:modules,id',
        ]);

        if (array_key_exists('module_ids', $validated)) {
            $offer->modules()->sync($validated['module_ids']);
            unset($validated['module_ids']);
        }

        $offer->update($validated);
        $offer->load('modules');

        return response()->json(['offer' => new OfferResource($offer->fresh())]);
    }

    public function destroy(Offer $offer): JsonResponse
    {
        $offer->modules()->detach();
        $offer->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function attachModules(Request $request, Offer $offer): JsonResponse
    {
        $validated = $request->validate([
            'module_ids'   => 'required|array',
            'module_ids.*' => 'integer|exists:modules,id',
        ]);

        $offer->modules()->syncWithoutDetaching($validated['module_ids']);
        $offer->load('modules');

        return response()->json(['offer' => new OfferResource($offer)]);
    }

    public function detachModules(Request $request, Offer $offer): JsonResponse
    {
        $validated = $request->validate([
            'module_ids'   => 'required|array',
            'module_ids.*' => 'integer|exists:modules,id',
        ]);

        $offer->modules()->detach($validated['module_ids']);
        $offer->load('modules');

        return response()->json(['offer' => new OfferResource($offer)]);
    }
}
