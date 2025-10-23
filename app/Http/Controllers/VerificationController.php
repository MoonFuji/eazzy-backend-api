<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\EmailVerificationCode;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class VerificationController extends Controller
{
    private function codeTtlMinutes(): int
    {
        return (int) env('EMAIL_VERIFICATION_CODE_TTL', 10); // minutes
    }

    private function generateCode(): string
    {
        // In development, use 4-digit code, otherwise 6-digit
        if (app()->environment('local', 'development')) {
            return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        }
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function verify(Request $request)
    {
        $data = $request->only(['email', 'code']);
        
        // Development bypass code
        if (app()->environment('local', 'development') && $data['code'] === '1234') {
            $user = User::where('email', $data['email'])->first();
            if (!$user) {
                return response()->json(['message' => 'User not found.'], 404);
            }
            
            if ($user->hasVerifiedEmail()) {
                return response()->json(['message' => 'Email already verified.']);
            }
            
            $user->markEmailAsVerified();
            event(new Verified($user));
            
            return response()->json(['message' => 'Email verified successfully (dev bypass).']);
        }
        
        $codeLength = app()->environment('local', 'development') ? 4 : 6;
        $validator = Validator::make($data, [
            'email' => ['required', 'email'],
            'code' => ["required", "digits:{$codeLength}"],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $data['email'])->first();
        if (!$user) {
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        $cacheKey = "email_verification:{$user->email}";
        $cachedData = Cache::get($cacheKey);

        if (!$cachedData) {
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        if (!Hash::check($data['code'], $cachedData['hashed_code'])) {
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        $user->markEmailAsVerified();
        event(new Verified($user));
        Cache::forget($cacheKey);

        return response()->json(['message' => 'Email verified successfully.']);
    }

    public function resend(Request $request)
    {
        $data = $request->only(['email']);
        $validator = Validator::make($data, [
            'email' => ['required', 'email'],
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

        // Generate and store verification code
        $code = $this->generateCode();
        $hashedCode = Hash::make($code);
        
        $cacheKey = "email_verification:{$user->email}";
        Cache::put($cacheKey, [
            'hashed_code' => $hashedCode,
            'user_id' => $user->id,
        ], now()->addMinutes($this->codeTtlMinutes()));

        // Send notification
        $user->notify(new EmailVerificationCode($code, $this->codeTtlMinutes()));

        return response()->json(['message' => 'Verification code sent to your email.']);
    }
}
