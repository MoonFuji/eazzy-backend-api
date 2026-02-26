<?php
namespace App\Http\Controllers;

use App\Models\LearningObjective;
use App\Services\LoggingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    /**
     * Get the authenticated user
     */
    public function show(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (! $user) {
                LoggingService::logSecurityEvent('unauthorized_access', [
                    'endpoint' => 'user',
                    'ip'       => $request->ip(),
                ]);

                return response()->json(['message' => 'Unauthorized'], 401);
            }

            LoggingService::logAuthEvent('user_info_accessed', [
                'user_id' => $user->id,
                'email'   => $user->email,
            ]);

            return response()->json([
                'user' => $user->only([
                    'id',
                    'full_name',
                    'email',
                    'email_verified_at',
                    'university_name',
                    'faculty',
                    'study_level',
                    'phone',
                    'language',
                    'role',
                    'is_active',
                    'last_login_at',
                ]),
            ]);

        } catch (\Exception $e) {
            LoggingService::logException($e, [
                'endpoint' => 'user',
                'user_id'  => $request->user()?->id,
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Set basic info (full_name, university, faculty, study_level, language)
     */
    public function setBasicInfo(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $data              = $request->only(['name', 'full_name', 'fullname', 'university_name', 'faculty', 'study_level', 'language']);
        $data['full_name'] = $data['full_name'] ?? $data['fullname'] ?? $data['name'] ?? null;
        unset($data['name'], $data['fullname']);
        $validator = Validator::make($data, [
            'full_name'       => ['nullable', 'string', 'max:255'],
            'university_name' => ['nullable', 'string', 'max:255'],
            'faculty'         => ['nullable', 'string', 'max:255'],
            'study_level'     => ['nullable', 'string', 'max:255'],
            'language'        => ['nullable', 'string', 'max:10'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $updateData = [];
        foreach (['full_name', 'university_name', 'faculty', 'study_level', 'language'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null) {
                $updateData[$field] = $data[$field];
            }
        }
        if (count($updateData) > 0) {
            $user->update($updateData);
        }

        LoggingService::logAuthEvent('user_basic_info_updated', [
            'user_id' => $user->id,
        ]);

        return response()->json([
            'message' => 'Basic info updated successfully.',
            'user'    => $user->only([
                'id',
                'full_name',
                'university_name',
                'faculty',
                'study_level',
                'language',
                'role',
                'is_active',
                'last_login_at',
            ]),
        ]);
    }

    /**
     * Set email and password
     */
    public function setEmailPassword(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            // Authenticated: update password (optional email)
            $data      = $request->only(['email', 'password']);
            $validator = Validator::make($data, [
                'email'    => ['nullable', 'email', 'max:255', 'unique:users,email,' . $user->id],
                'password' => ['nullable', 'string', 'min:8'],
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            if ($data['password'] ?? null) {
                $user->password = bcrypt($data['password']);
            }
            if ($data['email'] ?? null) {
                $user->email = $data['email'];
            }
            $user->save();

            LoggingService::logAuthEvent('user_email_password_updated', [
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'Email and password updated successfully.',
                'user'    => $user->only(['id', 'email']),
            ]);
        }

        // Unauthenticated: create user
        $data      = $request->only(['email', 'password']);
        $validator = Validator::make($data, [
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = \App\Models\User::create([
            'email'    => $data['email'],
            'password' => bcrypt($data['password']),
        ]);

        \Illuminate\Auth\Events\Registered::dispatch($user);

        $user->tokens()->delete();
        $token = $user->createToken('mobile')->plainTextToken;

        LoggingService::logAuthEvent('user_created_email_password', [
            'user_id' => $user->id,
            'email'   => $user->email,
        ]);

        return response()->json([
            'message' => 'User created. Please verify your email.',
            'token'   => $token,
            'user'    => $user->only(['id', 'email']),
        ], 201);
    }

    /**
     * Set phone and language (authenticated only)
     */
    public function setPhoneLanguage(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $data      = $request->only(['phone', 'language']);
        $validator = Validator::make($data, [
            'phone'    => ['nullable', 'string', 'max:20'],
            'language' => ['nullable', 'string', 'max:10'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $updateData = array_filter($data, fn($v) => $v !== null);
        if (count($updateData) > 0) {
            $user->update($updateData);
        }

        LoggingService::logAuthEvent('user_phone_language_updated', [
            'user_id' => $user->id,
        ]);

        return response()->json([
            'message' => 'Phone and language updated successfully.',
            'user'    => $user->only(['id', 'phone', 'language']),
        ]);
    }

    /**
     * Set learning objectives (array of strings)
     */
    public function setLearningObjectives(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $data      = $request->only(['objectives']);
        $validator = Validator::make($data, [
            'objectives'   => ['required', 'array', 'min:1'],
            'objectives.*' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user->learningObjectives()->delete();

        foreach ($data['objectives'] as $objective) {
            LearningObjective::create([
                'user_id'   => $user->id,
                'objective' => $objective,
            ]);
        }

        LoggingService::logAuthEvent('user_learning_objectives_updated', [
            'user_id' => $user->id,
            'count'   => count($data['objectives']),
        ]);

        return response()->json([
            'message'    => 'Learning objectives set successfully.',
            'objectives' => $user->learningObjectives()->pluck('objective')->toArray(),
        ], 201);
    }

    /**
     * Get learning objectives
     */
    public function getLearningObjectives(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $objectives = $user->learningObjectives()->pluck('objective')->toArray();
        return response()->json(['objectives' => $objectives]);
    }
}
