<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\UserResource;
use App\Models\Module;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ProfessorController extends Controller
{
    /**
     * List all professors with optional filtering.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = User::query()
            ->where('role', User::ROLE_PROFESSOR)
            ->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(fn($q) => $q
                    ->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
            );
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('is_verified')) {
            if ($request->boolean('is_verified')) {
                $query->whereNotNull('email_verified_at');
            } else {
                $query->whereNull('email_verified_at');
            }
        }

        // Include modules count and enrolled students count
        $query->withCount('modules')
            ->withCount(['modules as total_students_count' => function ($query) {
                $query->select(DB::raw('COALESCE(SUM((SELECT COUNT(*) FROM enrollments WHERE enrollments.module_id = modules.id)), 0)'));
            }]);

        $professors = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return UserResource::collection($professors);
    }

    /**
     * Get professor statistics summary.
     */
    public function stats(): JsonResponse
    {
        $totalProfessors    = User::where('role', User::ROLE_PROFESSOR)->count();
        $activeProfessors   = User::where('role', User::ROLE_PROFESSOR)->where('is_active', true)->count();
        $verifiedProfessors = User::where('role', User::ROLE_PROFESSOR)->whereNotNull('email_verified_at')->count();

        // Professors with at least one module
        $professorsWithModules = User::where('role', User::ROLE_PROFESSOR)
            ->whereHas('modules')
            ->count();

        // Professors with published modules
        $professorsWithPublishedModules = User::where('role', User::ROLE_PROFESSOR)
            ->whereHas('modules', fn($q) => $q->where('is_published', true))
            ->count();

        // Total modules owned by professors
        $totalModules     = Module::whereHas('professor', fn($q) => $q->where('role', User::ROLE_PROFESSOR))->count();
        $publishedModules = Module::whereHas('professor', fn($q) => $q->where('role', User::ROLE_PROFESSOR))
            ->where('is_published', true)
            ->count();

        return response()->json([
            'total_professors'                  => $totalProfessors,
            'active_professors'                 => $activeProfessors,
            'inactive_professors'               => $totalProfessors - $activeProfessors,
            'verified_professors'               => $verifiedProfessors,
            'unverified_professors'             => $totalProfessors - $verifiedProfessors,
            'professors_with_modules'           => $professorsWithModules,
            'professors_without_modules'        => $totalProfessors - $professorsWithModules,
            'professors_with_published_modules' => $professorsWithPublishedModules,
            'total_modules'                     => $totalModules,
            'published_modules'                 => $publishedModules,
        ]);
    }

    /**
     * Get a specific professor with details.
     */
    public function show(User $professor): JsonResponse
    {
        if ($professor->role !== User::ROLE_PROFESSOR) {
            return response()->json(['message' => 'User is not a professor'], Response::HTTP_NOT_FOUND);
        }

        $professor->load([
            'modules'        => fn($q)        => $q->withCount('enrollments')->orderBy('created_at', 'desc'),
            'deviceSessions' => fn($q) => $q->orderBy('last_seen_at', 'desc')->limit(5),
        ]);

        $professor->loadCount(['modules', 'deviceSessions', 'activityLogs']);

        // Calculate total students enrolled in professor's modules
        $totalStudents = DB::table('enrollments')
            ->whereIn('module_id', $professor->modules->pluck('id'))
            ->distinct('user_id')
            ->count('user_id');

        return response()->json([
            'professor'  => new UserResource($professor),
            'statistics' => [
                'total_modules'         => $professor->modules_count,
                'published_modules'     => $professor->modules->where('is_published', true)->count(),
                'total_students'        => $totalStudents,
                'total_lessons'         => $professor->modules->sum(fn($m) => $m->lessons()->count()),
                'total_device_sessions' => $professor->device_sessions_count,
                'total_activity_logs'   => $professor->activity_logs_count,
            ],
        ]);
    }

    /**
     * Create a new professor.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name'       => 'required|string|max:255',
            'email'           => 'required|email|unique:users,email',
            'password'        => 'required|string|min:8',
            'university_name' => 'nullable|string|max:255',
            'faculty'         => 'nullable|string|max:255',
            'phone'           => 'nullable|string|max:20',
            'language'        => 'nullable|string|max:10',
            'is_active'       => 'boolean',
        ]);

        $validated['role']     = User::ROLE_PROFESSOR;
        $validated['password'] = Hash::make($validated['password']);

        if ($request->boolean('mark_verified', false)) {
            $validated['email_verified_at'] = now();
        }

        $professor = User::create($validated);

        return response()->json([
            'message'   => 'Professor created successfully',
            'professor' => new UserResource($professor),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update a professor.
     */
    public function update(Request $request, User $professor): JsonResponse
    {
        if ($professor->role !== User::ROLE_PROFESSOR) {
            return response()->json(['message' => 'User is not a professor'], Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validate([
            'full_name'       => 'string|max:255',
            'email'           => ['email', Rule::unique('users', 'email')->ignore($professor->id)],
            'password'        => 'nullable|string|min:8',
            'university_name' => 'nullable|string|max:255',
            'faculty'         => 'nullable|string|max:255',
            'phone'           => 'nullable|string|max:20',
            'language'        => 'nullable|string|max:10',
            'is_active'       => 'boolean',
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        if ($request->has('mark_verified') && $request->boolean('mark_verified')) {
            $validated['email_verified_at'] = now();
        }

        $professor->update($validated);

        return response()->json([
            'message'   => 'Professor updated successfully',
            'professor' => new UserResource($professor->fresh()),
        ]);
    }

    /**
     * Delete a professor.
     */
    public function destroy(User $professor): JsonResponse
    {
        if ($professor->role !== User::ROLE_PROFESSOR) {
            return response()->json(['message' => 'User is not a professor'], Response::HTTP_NOT_FOUND);
        }

        // Check if professor has modules
        if ($professor->modules()->exists()) {
            return response()->json([
                'message' => 'Cannot delete professor with assigned modules. Reassign or delete modules first.',
            ], Response::HTTP_CONFLICT);
        }

        $professor->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Get all modules belonging to a professor.
     */
    public function modules(User $professor): JsonResponse
    {
        if ($professor->role !== User::ROLE_PROFESSOR) {
            return response()->json(['message' => 'User is not a professor'], Response::HTTP_NOT_FOUND);
        }

        $modules = $professor->modules()
            ->withCount(['lessons', 'enrollments'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'modules' => $modules,
        ]);
    }

    /**
     * Assign a module to a professor.
     */
    public function assignModule(Request $request, User $professor): JsonResponse
    {
        if ($professor->role !== User::ROLE_PROFESSOR) {
            return response()->json(['message' => 'User is not a professor'], Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validate([
            'module_id' => 'required|exists:modules,id',
        ]);

        $module = Module::findOrFail($validated['module_id']);

        // Check if module is already assigned to this professor
        if ($module->professor_id === $professor->id) {
            return response()->json([
                'message' => 'Module is already assigned to this professor',
            ], Response::HTTP_CONFLICT);
        }

        $previousProfessor = $module->professor;
        $module->update(['professor_id' => $professor->id]);

        return response()->json([
            'message'            => 'Module assigned successfully',
            'module'             => $module->fresh()->load('professor'),
            'previous_professor' => $previousProfessor ? new UserResource($previousProfessor) : null,
        ]);
    }

    /**
     * Unassign a module from a professor (set professor_id to null).
     */
    public function unassignModule(User $professor, Module $module): JsonResponse
    {
        if ($professor->role !== User::ROLE_PROFESSOR) {
            return response()->json(['message' => 'User is not a professor'], Response::HTTP_NOT_FOUND);
        }

        if ($module->professor_id !== $professor->id) {
            return response()->json([
                'message' => 'Module is not assigned to this professor',
            ], Response::HTTP_NOT_FOUND);
        }

        $module->update(['professor_id' => null]);

        return response()->json([
            'message' => 'Module unassigned successfully',
            'module'  => $module->fresh(),
        ]);
    }

    /**
     * Transfer modules from one professor to another.
     */
    public function transferModules(Request $request, User $professor): JsonResponse
    {
        if ($professor->role !== User::ROLE_PROFESSOR) {
            return response()->json(['message' => 'User is not a professor'], Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validate([
            'target_professor_id' => ['required', 'exists:users,id', function ($attribute, $value, $fail) {
                $targetUser = User::find($value);
                if (! $targetUser || $targetUser->role !== User::ROLE_PROFESSOR) {
                    $fail('Target user must be a professor.');
                }
            }],
            'module_ids'          => 'required|array|min:1',
            'module_ids.*'        => 'exists:modules,id',
        ]);

        $targetProfessor = User::findOrFail($validated['target_professor_id']);

        // Verify all modules belong to the source professor
        $modules = Module::whereIn('id', $validated['module_ids'])
            ->where('professor_id', $professor->id)
            ->get();

        if ($modules->count() !== count($validated['module_ids'])) {
            return response()->json([
                'message' => 'Some modules do not belong to this professor',
            ], Response::HTTP_BAD_REQUEST);
        }

        // Transfer modules
        Module::whereIn('id', $validated['module_ids'])
            ->update(['professor_id' => $targetProfessor->id]);

        return response()->json([
            'message'           => 'Modules transferred successfully',
            'transferred_count' => $modules->count(),
            'from_professor'    => new UserResource($professor),
            'to_professor'      => new UserResource($targetProfessor),
        ]);
    }

    /**
     * Toggle professor active status.
     */
    public function toggleActive(User $professor): JsonResponse
    {
        if ($professor->role !== User::ROLE_PROFESSOR) {
            return response()->json(['message' => 'User is not a professor'], Response::HTTP_NOT_FOUND);
        }

        $professor->update(['is_active' => ! $professor->is_active]);

        return response()->json([
            'professor' => new UserResource($professor->fresh()),
            'message'   => $professor->is_active ? 'Professor activated' : 'Professor deactivated',
        ]);
    }

    /**
     * Get a simple list of all professors for dropdowns/selects.
     */
    public function list(): JsonResponse
    {
        $professors = User::where('role', User::ROLE_PROFESSOR)
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'email']);

        return response()->json([
            'professors' => $professors,
        ]);
    }
}
