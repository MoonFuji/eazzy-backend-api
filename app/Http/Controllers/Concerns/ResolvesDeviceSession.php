<?php
namespace App\Http\Controllers\Concerns;

use App\Models\DeviceSession;
use Illuminate\Http\Request;

trait ResolvesDeviceSession
{
    protected function resolveDeviceSession(Request $request): ?DeviceSession
    {
        if ($request->attributes->has('device_session')) {
            return $request->attributes->get('device_session');
        }

        $token = $request->user()?->currentAccessToken();

        if (! $token || ! isset($token->id)) {
            return null;
        }

        return DeviceSession::query()
            ->where('token_id', $token->id)
            ->where('status', DeviceSession::STATUS_ACTIVE)
            ->first();
    }

    protected function resolveDeviceSessionOrAbort(Request $request): DeviceSession
    {
        $session = $this->resolveDeviceSession($request);

        abort_unless((bool) $session, 401, 'Device session missing or expired.');

        return $session;
    }
}
