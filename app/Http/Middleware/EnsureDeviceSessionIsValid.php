<?php
namespace App\Http\Middleware;

use App\Models\DeviceSession;
use App\Services\LoggingService;
use Closure;
use Illuminate\Http\Request;

class EnsureDeviceSessionIsValid
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->user()?->currentAccessToken();

        if (! $token || ! isset($token->id)) {
            return $next($request);
        }

        $session = DeviceSession::query()
            ->where('token_id', $token->id)
            ->where('status', DeviceSession::STATUS_ACTIVE)
            ->first();

        if (! $session) {
            $token->delete();

            LoggingService::logSecurityEvent('device_session_invalid', [
                'user_id'  => $request->user()?->id,
                'token_id' => $token->id,
            ]);

            return response()->json([
                'message' => 'Session expired. Please login again.',
            ], 401);
        }

        $updatedInfo = $session->device_info ?? [];
        if (! is_array($updatedInfo)) {
            $updatedInfo = [];
        }

        $updatedInfo['last_ip']         = $request->ip();
        $updatedInfo['last_user_agent'] = $request->userAgent();

        $session->forceFill([
            'last_seen_at' => now(),
            'device_info'  => $updatedInfo,
        ])->save();

        $request->attributes->set('device_session', $session);

        return $next($request);
    }
}
