<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Notifications\PasswordResetCode;
use App\Services\LoggingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    private function codeTtlMinutes(): int
    {
        return (int) env('EMAIL_VERIFICATION_CODE_TTL', 10);
    }

    private function passwordResetTtlMinutes(): int
    {
        return (int) env('PASSWORD_RESET_CODE_TTL', 10);
    }

    private function generateCode(): string
    {
        if (app()->environment('local', 'development')) {
            return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        }
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function register(Request $request)
    {
        $data = $request->only(['name', 'email', 'password']);

        $validator = Validator::make($data, [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $code       = $this->generateCode();
        $hashedCode = Hash::make($code);

        $cacheKey = "email_verification:{$user->email}";
        Cache::put($cacheKey, [
            'hashed_code' => $hashedCode,
            'user_id'     => $user->id,
        ], now()->addMinutes($this->codeTtlMinutes()));

        $user->notify(new EmailVerificationCode($code, $this->codeTtlMinutes()));

        LoggingService::logAuthEvent('user_registered', [
            'user_id' => $user->id,
            'email'   => $user->email,
            'name'    => $user->name,
        ]);

        return response()->json(['message' => 'Registered. Please check your email for verification code.'], 201);
    }

    public function login(Request $request)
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

        $user->tokens()->delete();
        $token = $user->createToken('mobile')->plainTextToken;

        LoggingService::logAuthEvent('user_logged_in', [
            'user_id' => $user->id,
            'email'   => $user->email,
        ]);

        return response()->json(['token' => $token, 'user' => $user->only(['id', 'name', 'email'])]);
    }

    public function verifyEmail(Request $request)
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

    public function resendVerificationCode(Request $request)
    {
        $data = $request->only(['email']);

        $validator = Validator::make($data, [
            'email' => ['required', 'email'],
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

        return response()->json(['message' => 'Verification code resent.']);
    }

    public function forgotPassword(Request $request)
    {
        $data = $request->only(['email']);

        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $data['email'])->first();

        if ($user) {
            $code   = $this->generateCode();
            $hashed = Hash::make($code);

            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('password_reset_tokens')->insert([
                'email'      => $user->email,
                'token'      => $hashed,
                'created_at' => now(),
            ]);

            $user->notify(new PasswordResetCode($code, $this->passwordResetTtlMinutes()));
        }

        return response()->json(['message' => 'If that email exists, a password reset code has been sent.']);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->only(['email', 'code', 'password', 'password_confirmation']);

        $validator = Validator::make($data, [
            'email'    => ['required', 'email'],
            'code'     => ['required', 'digits_between:4,6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        $record = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        if (! $record) {
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        $created = Carbon::parse($record->created_at);
        if ($created->lt(now()->subMinutes($this->passwordResetTtlMinutes()))) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        if (! Hash::check($data['code'], $record->token)) {
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->tokens()->delete();

        LoggingService::logAuthEvent('password_reset', [
            'user_id' => $user->id,
            'email'   => $user->email,
        ]);

        return response()->json(['message' => 'Password reset successful.']);
    }
}
