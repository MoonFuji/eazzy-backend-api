<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Services\LoggingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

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
        $data = $request->only(['email', 'password']);
        
        $validator = Validator::make($data, [
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            LoggingService::logSecurityEvent('login_failed', [
                'email'  => $data['email'],
                'reason' => 'invalid_credentials',
            ]);
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if (!$user->hasVerifiedEmail()) {
            LoggingService::logSecurityEvent('login_failed', [
                'user_id' => $user->id,
                'email'   => $user->email,
                'reason'  => 'email_not_verified',
            ]);
            return response()->json(['message' => 'Email not verified.'], 403);
        }

        $user->tokens()->delete();
        $token = $user->createToken('mobile')->plainTextToken;

        LoggingService::logAuthEvent('user_logged_in', [
            'user_id' => $user->id,
            'email'   => $user->email,
        ]);

        return response()->json([
            'token' => $token, 
            'user' => $user->only(['id', 'name', 'email', 'university_name', 'faculty', 'study_level', 'phone', 'language'])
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
            $user = \Laravel\Sanctum\PersonalAccessToken::findToken($request->bearerToken())?->tokenable;
        }
        
        if ($user) {
            // Authenticated: update basic info
            $data = $request->only(['university_name', 'fullname', 'faculty', 'study_level', 'language']);
            
            $validator = Validator::make($data, [
                'university_name' => ['nullable', 'string', 'max:255'],
                'fullname'        => ['nullable', 'string', 'max:255'],
                'faculty'         => ['nullable', 'string', 'max:255'],
                'study_level'     => ['nullable', 'string', 'max:255'],
                'language'        => ['nullable', 'string', 'max:10'],
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $updateData = array_filter($data, fn($v) => $v !== null);
            if (count($updateData) > 0) {
                $user->update($updateData);
            }

            LoggingService::logAuthEvent('user_basic_info_updated', [
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'Basic info updated successfully.',
                'user'    => $user->only(['id', 'university_name', 'fullname', 'faculty', 'study_level', 'language']),
            ]);
        }

        // Unauthenticated: create user and return token
        $data = $request->only(['university_name', 'fullname', 'faculty', 'study_level', 'language']);
        
        $validator = Validator::make($data, [
            'university_name' => ['required', 'string', 'max:255'],
            'fullname'        => ['required', 'string', 'max:255'],
            'faculty'         => ['required', 'string', 'max:255'],
            'study_level'     => ['required', 'string', 'max:255'],
            'language'        => ['required', 'string', 'max:10'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'university_name' => $data['university_name'],
            'name'            => $data['fullname'], // Using 'name' field for fullname
            'faculty'         => $data['faculty'],
            'study_level'     => $data['study_level'],
            'language'        => $data['language'],
        ]);

        $user->tokens()->delete();
        $token = $user->createToken('mobile')->plainTextToken;

        LoggingService::logAuthEvent('user_created_basic_info', [
            'user_id' => $user->id,
        ]);

        return response()->json([
            'message' => 'User created successfully.',
            'token'   => $token,
            'user'    => $user->only(['id', 'university_name', 'name', 'faculty', 'study_level', 'language']),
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
            $user = \Laravel\Sanctum\PersonalAccessToken::findToken($request->bearerToken())?->tokenable;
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

            $updateData = [];
            if ($data['email'] ?? null) {
                $updateData['email'] = $data['email'];
            }
            if ($data['password'] ?? null) {
                $updateData['password'] = Hash::make($data['password']);
            }
            if ($data['phone'] ?? null) {
                $updateData['phone'] = $data['phone'];
            }
            if ($data['language'] ?? null) {
                $updateData['language'] = $data['language'];
            }

            if (count($updateData) > 0) {
                $user->update($updateData);
            }

            // Always send verification code if email is provided
            if ($data['email'] ?? null) {
                $code = $this->generateCode();
                $hashedCode = Hash::make($code);

                $cacheKey = "email_verification:{$user->email}";
                Cache::put($cacheKey, [
                    'hashed_code' => $hashedCode,
                    'user_id' => $user->id,
                ], now()->addMinutes($this->codeTtlMinutes()));

                $user->notify(new EmailVerificationCode($code, $this->codeTtlMinutes()));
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
        $data = $request->only(['email', 'password', 'phone', 'language']);
        
        $validator = Validator::make($data, [
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone'    => ['nullable', 'string', 'max:20'],
            'language' => ['nullable', 'string', 'max:10'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'phone'    => $data['phone'] ?? null,
            'language' => $data['language'] ?? null,
        ]);

        // Send verification code automatically
        $code = $this->generateCode();
        $hashedCode = Hash::make($code);

        $cacheKey = "email_verification:{$user->email}";
        Cache::put($cacheKey, [
            'hashed_code' => $hashedCode,
            'user_id' => $user->id,
        ], now()->addMinutes($this->codeTtlMinutes()));

        $user->notify(new EmailVerificationCode($code, $this->codeTtlMinutes()));

        $user->tokens()->delete();
        $token = $user->createToken('mobile')->plainTextToken;

        LoggingService::logAuthEvent('user_created_email_password', [
            'user_id' => $user->id,
            'email'   => $user->email,
        ]);

        return response()->json([
            'message' => 'User created successfully. Please check your email for verification code.',
            'token'   => $token,
            'user'    => $user->only(['id', 'email', 'phone', 'language']),
        ], 201);
    }

    /**
     * Learning Objectives Endpoint
     * Receives array of strings
     */
    public function learningObjectives(Request $request): JsonResponse
    {
        // Check for authentication manually
        $user = null;
        if ($request->bearerToken()) {
            $user = \Laravel\Sanctum\PersonalAccessToken::findToken($request->bearerToken())?->tokenable;
        }
        
        if (!$user) {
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
        if (!$user) {
            return response()->json(['message' => 'If that email exists, a verification code has been sent.']);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        $code = $this->generateCode();
        $hashedCode = Hash::make($code);

        $cacheKey = "email_verification:{$user->email}";
        Cache::put($cacheKey, [
            'hashed_code' => $hashedCode,
            'user_id' => $user->id,
        ], now()->addMinutes($this->codeTtlMinutes()));

        $user->notify(new EmailVerificationCode($code, $this->codeTtlMinutes()));

        LoggingService::logAuthEvent('verification_code_resent', [
            'user_id' => $user->id,
            'email' => $user->email,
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
            'code' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $data['email'])->first();
        if (!$user) {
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
                'email' => $user->email,
            ]);

            return response()->json(['message' => 'Email verified successfully (dev bypass).']);
        }

        $cacheKey = "email_verification:{$user->email}";
        $cached = Cache::get($cacheKey);

        if (!$cached || !Hash::check($data['code'], $cached['hashed_code'])) {
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        $user->markEmailAsVerified();
        Cache::forget($cacheKey);

        LoggingService::logAuthEvent('email_verified', [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return response()->json(['message' => 'Email verified successfully.']);
    }
}
