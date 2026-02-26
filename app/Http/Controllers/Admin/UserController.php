<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = User::query()->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(fn($q) => $q
                    ->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
            );
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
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

        $query->withCount(['enrollments', 'deviceSessions', 'activityLogs']);

        $users = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        $user->loadCount(['enrollments', 'deviceSessions', 'activityLogs']);
        $user->load([
            'enrollments.module',
            'deviceSessions' => fn($q) => $q->orderBy('last_seen_at', 'desc')->limit(5),
        ]);

        return new UserResource($user);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name'       => 'required|string|max:255',
            'email'           => 'required|email|unique:users,email',
            'password'        => 'required|string|min:8',
            'university_name' => 'nullable|string|max:255',
            'faculty'         => 'nullable|string|max:255',
            'study_level'     => 'nullable|string|max:50',
            'phone'           => 'nullable|string|max:20',
            'language'        => 'nullable|string|max:10',
            'role'            => ['required', Rule::in([User::ROLE_STUDENT, User::ROLE_PROFESSOR, User::ROLE_ADMIN])],
            'is_active'       => 'boolean',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        if ($request->boolean('mark_verified', false)) {
            $validated['email_verified_at'] = now();
        }

        $user = User::create($validated);

        return response()->json(['user' => new UserResource($user)], Response::HTTP_CREATED);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'full_name'       => 'string|max:255',
            'email'           => ['email', Rule::unique('users', 'email')->ignore($user->id)],
            'password'        => 'nullable|string|min:8',
            'university_name' => 'nullable|string|max:255',
            'faculty'         => 'nullable|string|max:255',
            'study_level'     => 'nullable|string|max:50',
            'phone'           => 'nullable|string|max:20',
            'language'        => 'nullable|string|max:10',
            'role'            => [Rule::in([User::ROLE_STUDENT, User::ROLE_PROFESSOR, User::ROLE_ADMIN])],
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

        $user->update($validated);

        return response()->json(['user' => new UserResource($user->fresh())]);
    }

    public function destroy(User $user): JsonResponse
    {
        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'Cannot delete your own account'], Response::HTTP_FORBIDDEN);
        }

        $user->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function toggleActive(User $user): JsonResponse
    {
        // Prevent self-deactivation
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'Cannot deactivate your own account'], Response::HTTP_FORBIDDEN);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return response()->json([
            'user'    => new UserResource($user->fresh()),
            'message' => $user->is_active ? 'User activated' : 'User deactivated',
        ]);
    }

    public function revokeAllSessions(User $user): JsonResponse
    {
        // Revoke all device sessions
        $user->deviceSessions()->update(['status' => 'revoked']);

        // Revoke all tokens
        $user->tokens()->delete();

        return response()->json(['message' => 'All sessions revoked successfully']);
    }
}
