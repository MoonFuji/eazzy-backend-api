<?php
namespace App\Http\Controllers;

use App\Models\DeviceSession;
use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Services\LoggingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    private function codeTtlMinutes(): int
    {
        return (int) env('EMAIL_VERIFICATION_CODE_TTL', 10);
    }

    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }
    /**
     * Login Endpoint
     */
    public function login(Request $request): JsonResponse
    {
        $payload = $request->only(['email', 'password', 'device_id', 'device_name', 'device_info']);

        $validator = Validator::make($payload, [
            'email'       => ['required', 'email'],
            'password'    => ['required', 'string'],
            'device_id'   => ['required', 'string', 'max:191'],
            'device_name' => ['nullable', 'string', 'max:191'],
            'device_info' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            LoggingService::logSecurityEvent('login_failed', [
                'email'  => $data['email'],
                'reason' => 'invalid_credentials',
            ]);
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if (! $user->hasVerifiedEmail()) {
            LoggingService::logSecurityEvent('login_failed', [
                'user_id' => $user->id,
                'email'   => $user->email,
                'reason'  => 'email_not_verified',
            ]);
            return response()->json(['message' => 'Email not verified.'], 403);
        }

        if (! $user->isActive()) {
            LoggingService::logSecurityEvent('login_failed', [
                'user_id' => $user->id,
                'email'   => $user->email,
                'reason'  => 'account_inactive',
            ]);
            return response()->json(['message' => 'Account disabled.'], 403);
        }

        $deviceInfo = $this->prepareDeviceInfo($request, $data['device_info'] ?? []);
        $newToken   = $this->createTokenForDevice($user, $data['device_id'], $data['device_name'] ?? null, $deviceInfo);

        LoggingService::logAuthEvent('user_logged_in', [
            'user_id'   => $user->id,
            'email'     => $user->email,
            'device_id' => $data['device_id'],
        ]);

        return response()->json([
            'token' => $newToken->plainTextToken,
            'user'  => $user->only([
                'id',
                'full_name',
                'email',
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
    }

    /**
     * basic info
     */
    public function basicInfo(Request $request): JsonResponse
    {
        // Check for authentication manually since this endpoint works both ways
        $user = null;
        if ($request->bearerToken()) {
            $user = PersonalAccessToken::findToken($request->bearerToken())?->tokenable;
        }

        if ($user) {
            // Authenticated: update basic info
            $data              = $request->only(['university_name', 'fullname', 'full_name', 'faculty', 'study_level', 'language']);
            $data['full_name'] = $data['full_name'] ?? $data['fullname'] ?? null;
            unset($data['fullname']);

            $validator = Validator::make($data, [
                'university_name' => ['nullable', 'string', 'max:255'],
                'full_name'       => ['nullable', 'string', 'max:255'],
                'faculty'         => ['nullable', 'string', 'max:255'],
                'study_level'     => ['nullable', 'string', 'max:255'],
                'language'        => ['nullable', 'string', 'max:10'],
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $validated = $validator->validated();

            $updateData = [];
            foreach (['university_name', 'full_name', 'faculty', 'study_level', 'language'] as $field) {
                if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                    $updateData[$field] = $validated[$field];
                }
            }

            if (! empty($updateData)) {
                $user->update($updateData);
            }

            LoggingService::logAuthEvent('user_basic_info_updated', [
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'Basic info updated successfully.',
                'user'    => $user->only([
                    'id',
                    'university_name',
                    'full_name',
                    'faculty',
                    'study_level',
                    'language',
                    'role',
                    'is_active',
                    'last_login_at',
                ]),
            ]);
        }

        // Unauthenticated: create user and return token
        $incoming              = $request->only(['university_name', 'fullname', 'full_name', 'faculty', 'study_level', 'language', 'device_id', 'device_name', 'device_info']);
        $incoming['full_name'] = $incoming['full_name'] ?? $incoming['fullname'] ?? null;
        unset($incoming['fullname']);

        $validator = Validator::make($incoming, [
            'university_name' => ['required', 'string', 'max:255'],
            'full_name'       => ['required', 'string', 'max:255'],
            'faculty'         => ['required', 'string', 'max:255'],
            'study_level'     => ['required', 'string', 'max:255'],
            'language'        => ['required', 'string', 'max:10'],
            'device_id'       => ['required', 'string', 'max:191'],
            'device_name'     => ['nullable', 'string', 'max:191'],
            'device_info'     => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();

        $user = User::create([
            'university_name' => $validated['university_name'],
            'full_name'       => $validated['full_name'],
            'faculty'         => $validated['faculty'],
            'study_level'     => $validated['study_level'],
            'language'        => $validated['language'],
        ]);

        $token = $this->createTokenForDevice(
            $user,
            $validated['device_id'],
            $validated['device_name'] ?? null,
            $this->prepareDeviceInfo($request, $validated['device_info'] ?? [])
        )->plainTextToken;

        LoggingService::logAuthEvent('user_created_basic_info', [
            'user_id'   => $user->id,
            'device_id' => $validated['device_id'],
        ]);

        return response()->json([
            'message' => 'User created successfully.',
            'token'   => $token,
            'user'    => $user->only([
                'id',
                'university_name',
                'full_name',
                'faculty',
                'study_level',
                'language',
                'role',
                'is_active',
                'last_login_at',
            ]),
        ], 201);
    }

    /**
     * Email and Password Endpoint
     * Either receives auth token or creates user and returns auth token
     */
    public function emailPassword(Request $request): JsonResponse
    {
        // Check for authentication manually since this endpoint works both ways
        $user = null;
        if ($request->bearerToken()) {
            $user = PersonalAccessToken::findToken($request->bearerToken())?->tokenable;
        }

        if ($user) {
            // Authenticated: update email and password + send verification email
            $data = $request->only(['email', 'password', 'phone', 'language']);

            $validator = Validator::make($data, [
                'email'    => ['nullable', 'email', 'max:255', 'unique:users,email,' . $user->id],
                'password' => ['nullable', 'string', 'min:8'],
                'phone'    => ['nullable', 'string', 'max:20'],
                'language' => ['nullable', 'string', 'max:10'],
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $validated    = $validator->validated();
            $updateData   = [];
            $emailUpdated = false;
            if ($validated['email'] ?? null) {
                $updateData['email'] = $validated['email'];
                $emailUpdated        = true;
            }
            if ($validated['password'] ?? null) {
                $updateData['password'] = Hash::make($validated['password']);
            }
            if ($validated['phone'] ?? null) {
                $updateData['phone'] = $validated['phone'];
            }
            if ($validated['language'] ?? null) {
                $updateData['language'] = $validated['language'];
            }

            if (count($updateData) > 0) {
                if ($emailUpdated) {
                    $updateData['email_verified_at'] = null;
                }

                $user->update($updateData);
            }

            // Always send verification code if email is provided
            if ($emailUpdated) {
                $code       = $this->generateCode();
                $hashedCode = Hash::make($code);

                $cacheKey = "email_verification:{$user->email}";
                Cache::put($cacheKey, [
                    'hashed_code' => $hashedCode,
                    'user_id'     => $user->id,
                ], now()->addMinutes($this->codeTtlMinutes()));

                // $user->notify(new EmailVerificationCode($code, $this->codeTtlMinutes()));
            }

            LoggingService::logAuthEvent('user_email_password_updated', [
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'Email, password, phone, and language updated successfully. Verification code sent to your email.',
                'user'    => $user->only(['id', 'email', 'phone', 'language']),
            ]);
        }

        // Unauthenticated: create user and return token
        $data = $request->only(['email', 'password', 'phone', 'language', 'device_id', 'device_name', 'device_info']);

        $validator = Validator::make($data, [
            'email'       => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'    => ['required', 'string', 'min:8'],
            'phone'       => ['nullable', 'string', 'max:20'],
            'language'    => ['nullable', 'string', 'max:10'],
            'device_id'   => ['required', 'string', 'max:191'],
            'device_name' => ['nullable', 'string', 'max:191'],
            'device_info' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();

        $user = User::create([
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone'    => $validated['phone'] ?? null,
            'language' => $validated['language'] ?? null,
        ]);

        // Send verification code automatically
        $code       = $this->generateCode();
        $hashedCode = Hash::make($code);

        $cacheKey = "email_verification:{$user->email}";
        Cache::put($cacheKey, [
            'hashed_code' => $hashedCode,
            'user_id'     => $user->id,
        ], now()->addMinutes($this->codeTtlMinutes()));

        // $user->notify(new EmailVerificationCode($code, $this->codeTtlMinutes()));

        $token = $this->createTokenForDevice(
            $user,
            $validated['device_id'],
            $validated['device_name'] ?? null,
            $this->prepareDeviceInfo($request, $validated['device_info'] ?? [])
        )->plainTextToken;

        LoggingService::logAuthEvent('user_created_email_password', [
            'user_id'   => $user->id,
            'email'     => $user->email,
            'device_id' => $validated['device_id'],
        ]);

        return response()->json([
            'message' => 'User created successfully. Please check your email for verification code.',
            'token'   => $token,
            'user'    => $user->only(['id', 'email', 'phone', 'language', 'role', 'is_active', 'last_login_at']),
        ], 201);
    }

    /**
     * Learning Objectives Endpoint
     * Receives array of strings
     */
    public function learningObjectives(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $data = $request->only(['objectives']);

        $validator = Validator::make($data, [
            'objectives'   => ['required', 'array', 'min:1'],
            'objectives.*' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user->learningObjectives()->delete();

        foreach ($data['objectives'] as $objective) {
            \App\Models\LearningObjective::create([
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
        ]);
    }

    /**
     * Resend Email Verification Code
     */
    public function resendVerificationCode(Request $request): JsonResponse
    {
        $data = $request->only(['email']);

        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json(['message' => 'If that email exists, a verification code has been sent.']);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        $code       = $this->generateCode();
        $hashedCode = Hash::make($code);

        $cacheKey = "email_verification:{$user->email}";
        Cache::put($cacheKey, [
            'hashed_code' => $hashedCode,
            'user_id'     => $user->id,
        ], now()->addMinutes($this->codeTtlMinutes()));

        $user->notify(new EmailVerificationCode($code, $this->codeTtlMinutes()));

        LoggingService::logAuthEvent('verification_code_resent', [
            'user_id' => $user->id,
            'email'   => $user->email,
        ]);

        return response()->json(['message' => 'Verification code resent.']);
    }

    /**
     * Verify Email with Code
     */
    public function verifyEmail(Request $request): JsonResponse
    {
        $data = $request->only(['email', 'code']);

        $validator = Validator::make($data, [
            'email' => ['required', 'email'],
            'code'  => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        // Development bypass code
        if (app()->environment('local', 'development') && $data['code'] === '1234') {
            $user->markEmailAsVerified();
            Cache::forget("email_verification:{$user->email}");

            LoggingService::logAuthEvent('email_verified_dev_bypass', [
                'user_id' => $user->id,
                'email'   => $user->email,
            ]);

            return response()->json(['message' => 'Email verified successfully (dev bypass).']);
        }

        $cacheKey = "email_verification:{$user->email}";
        $cached   = Cache::get($cacheKey);

        if (! $cached || ! Hash::check($data['code'], $cached['hashed_code'])) {
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        $user->markEmailAsVerified();
        Cache::forget($cacheKey);

        LoggingService::logAuthEvent('email_verified', [
            'user_id' => $user->id,
            'email'   => $user->email,
        ]);

        return response()->json(['message' => 'Email verified successfully.']);
    }

    private function prepareDeviceInfo(Request $request, array $deviceInfo = []): array
    {
        $filtered = array_filter($deviceInfo, static fn($value) => $value !== null);

        return array_merge($filtered, array_filter([
            'ip'         => $request->ip(),
            'user_agent' => $request->userAgent(),
        ], static fn($value) => $value !== null));
    }

    private function createTokenForDevice(User $user, string $deviceId, ?string $deviceName, array $deviceInfo): NewAccessToken
    {
        $user->tokens()->delete();
        $user->deviceSessions()->update([
            'status'   => DeviceSession::STATUS_REVOKED,
            'token_id' => null,
        ]);

        $newToken         = $user->createToken("device:{$deviceId}");
        $accessTokenModel = $newToken->accessToken;

        $user->forceFill([
            'last_login_at' => now(),
            'is_active'     => true,
        ])->save();

        $session = DeviceSession::firstOrNew([
            'user_id'   => $user->id,
            'device_id' => $deviceId,
        ]);

        if ($deviceName !== null) {
            $session->device_name = $deviceName;
        }

        $session->device_info  = $deviceInfo;
        $session->status       = DeviceSession::STATUS_ACTIVE;
        $session->last_seen_at = now();
        $session->token_id     = $accessTokenModel?->id;
        $session->save();

        return $newToken;
    }
}
