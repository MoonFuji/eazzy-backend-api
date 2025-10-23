<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PasswordResetController extends Controller
{
    private function codeTtlMinutes(): int
    {
        return (int) env('PASSWORD_RESET_CODE_TTL', 10); // minutes
    }

    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    // Step 1: Request a reset code via email (does not reveal if email exists)
    public function sendCode(Request $request)
    {
        $data      = $request->only(['email']);
        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $data['email'])->first();

        if ($user) {
            // generate and store hashed code
            $code   = $this->generateCode();
            $hashed = Hash::make($code);

            // Remove previous tokens for this email
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            DB::table('password_reset_tokens')->insert([
                'email'      => $user->email,
                'token'      => $hashed,
                'created_at' => now(),
            ]);

            // Send notification (email)
            $user->notify(new PasswordResetCode($code, $this->codeTtlMinutes()));
        }

        // Always return success to avoid user enumeration
        return response()->json(['message' => 'If that email exists, a reset code has been sent.']);
    }

    // Step 2: Reset password using email + code
    public function resetWithCode(Request $request)
    {
        $data      = $request->only(['email', 'code', 'password', 'password_confirmation']);
        $validator = Validator::make($data, [
            'email'    => ['required', 'email'],
            'code'     => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            // same response to avoid enumeration
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        $record = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        if (! $record) {
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        $created = Carbon::parse($record->created_at);
        if ($created->lt(now()->subMinutes($this->codeTtlMinutes()))) {
            // Expired
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        if (! Hash::check($data['code'], $record->token)) {
            return response()->json(['message' => 'Invalid code or expired.'], 422);
        }

        // Update password
        $user->password = Hash::make($data['password']);
        $user->save();

        // Cleanup reset token and revoke API tokens (logout everywhere)
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->tokens()->delete();

        return response()->json(['message' => 'Password reset successful.']);
    }
}
