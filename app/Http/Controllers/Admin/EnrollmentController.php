<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\EnrollmentResource;
use App\Models\Enrollment;
use App\Models\Module;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class EnrollmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Enrollment::query()
            ->with(['user:id,full_name,email', 'module:id,title,slug'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('module_id')) {
            $query->where('module_id', $request->integer('module_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('expired')) {
            if ($request->boolean('expired')) {
                $query->where('expires_at', '<', now());
            } else {
                $query->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()));
            }
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->whereHas('user', fn($q) => $q
                    ->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
            );
        }

        $enrollments = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return EnrollmentResource::collection($enrollments);
    }

    public function show(Enrollment $enrollment): EnrollmentResource
    {
        $enrollment->load(['user', 'module']);

        return new EnrollmentResource($enrollment);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id'     => 'required|integer|exists:users,id',
            'module_id'   => 'required|integer|exists:modules,id',
            'status'      => 'string|max:50',
            'enrolled_at' => 'nullable|date',
            'expires_at'  => 'nullable|date|after:enrolled_at',
        ]);

        // Check for duplicate enrollment
        $exists = Enrollment::where('user_id', $validated['user_id'])
            ->where('module_id', $validated['module_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'User is already enrolled in this module',
            ], Response::HTTP_CONFLICT);
        }

        $validated['enrolled_at'] = $validated['enrolled_at'] ?? now();
        $validated['status']      = $validated['status'] ?? 'active';

        $enrollment = Enrollment::create($validated);
        $enrollment->load(['user', 'module']);

        return response()->json(['enrollment' => new EnrollmentResource($enrollment)], Response::HTTP_CREATED);
    }

    public function update(Request $request, Enrollment $enrollment): JsonResponse
    {
        $validated = $request->validate([
            'status'      => 'string|max:50',
            'enrolled_at' => 'nullable|date',
            'expires_at'  => 'nullable|date',
        ]);

        $enrollment->update($validated);
        $enrollment->load(['user', 'module']);

        return response()->json(['enrollment' => new EnrollmentResource($enrollment->fresh())]);
    }

    public function destroy(Enrollment $enrollment): JsonResponse
    {
        $enrollment->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function bulkEnroll(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_ids'   => 'required|array',
            'user_ids.*' => 'integer|exists:users,id',
            'module_id'  => 'required|integer|exists:modules,id',
            'status'     => 'string|max:50',
            'expires_at' => 'nullable|date',
        ]);

        $module    = Module::findOrFail($validated['module_id']);
        $created   = 0;
        $skipped   = 0;
        $status    = $validated['status'] ?? 'active';
        $expiresAt = $validated['expires_at'] ?? null;

        foreach ($validated['user_ids'] as $userId) {
            $exists = Enrollment::where('user_id', $userId)
                ->where('module_id', $module->id)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            Enrollment::create([
                'user_id'     => $userId,
                'module_id'   => $module->id,
                'status'      => $status,
                'enrolled_at' => now(),
                'expires_at'  => $expiresAt,
            ]);

            $created++;
        }

        return response()->json([
            'message' => "Enrolled {$created} users, skipped {$skipped} (already enrolled)",
            'created' => $created,
            'skipped' => $skipped,
        ]);
    }

    public function userEnrollments(User $user): AnonymousResourceCollection
    {
        $enrollments = $user->enrollments()
            ->with('module')
            ->orderBy('created_at', 'desc')
            ->get();

        return EnrollmentResource::collection($enrollments);
    }

    public function moduleEnrollments(Module $module): AnonymousResourceCollection
    {
        $enrollments = $module->enrollments()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return EnrollmentResource::collection($enrollments);
    }
}
