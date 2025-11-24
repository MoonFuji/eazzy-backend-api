<?php
namespace App\Services;

use App\Models\DeviceSession;
use App\Models\Lesson;
use App\Models\LessonAsset;
use App\Models\StudentDownload;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use RuntimeException;

class LessonDownloadService
{
    public function prepareDownloadBundle(Lesson $lesson, User $user, DeviceSession $deviceSession): ?array
    {
        $lesson->loadMissing(['asset', 'module']);

        if (! $lesson->asset || $lesson->asset->transcode_status !== 'ready') {
            return null;
        }

        $this->assertLessonAccess($lesson, $user);
        $this->assertDeviceIntegrity($deviceSession);

        $download     = $this->getOrCreateDownload($lesson, $user, $deviceSession);
        $manifest     = $this->buildManifestUrl($lesson->asset);
        $licenseToken = $this->mintLicenseToken($lesson, $user, $deviceSession, $download);

        return [
            'manifest_url'        => $manifest['url'],
            'manifest_expires_at' => $manifest['expires_at']->toIso8601String(),
            'license_token'       => $licenseToken,
            'license_expires_at'  => optional($download->license_expires_at)->toIso8601String(),
            'file_size_mb'        => $lesson->asset->file_size_mb,
            'duration_seconds'    => $lesson->asset->duration_seconds,
            'segment_prefix'      => $lesson->asset->segment_prefix,
            'transcode_status'    => $lesson->asset->transcode_status,
        ];
    }

    public function issueLicense(string $licenseToken, Lesson $lesson, User $user, DeviceSession $deviceSession): array
    {
        $lesson->loadMissing('asset', 'module');

        if (! $lesson->asset || $lesson->asset->transcode_status !== 'ready') {
            throw new RuntimeException('Lesson asset is not ready for download.');
        }

        $this->assertLessonAccess($lesson, $user);
        $this->assertDeviceIntegrity($deviceSession);

        $download = $this->findDownloadOrFail($lesson, $user, $deviceSession);

        if ($download->isRevoked()) {
            throw new AuthorizationException('Download access revoked for this device.');
        }

        $payload = $this->decodeLicenseToken($licenseToken);

        $this->assertTokenMatchesContext($payload, $lesson, $user, $deviceSession);

        $hashedToken = $this->hashToken($licenseToken);
        if ($download->license_token_hash !== $hashedToken) {
            throw new AuthorizationException('License token mismatch.');
        }

        $now       = Carbon::now();
        $plainKey  = $lesson->asset->getPlainKey();
        $keyBase64 = base64_encode($plainKey);

        $download->forceFill([
            'last_seen_at'     => $now,
            'license_key_hash' => hash('sha256', $keyBase64),
        ])->save();

        $licenseExpiresAt = $download->license_expires_at ?? $now->copy()->addDays($this->defaultLicenseTtlDays());
        $offlineGraceEnds = $licenseExpiresAt->copy()->addDays($this->offlineGraceDays());

        LoggingService::logSecurityEvent('lesson_license_issued', [
            'user_id'     => $user->id,
            'lesson_id'   => $lesson->id,
            'device_id'   => $deviceSession->device_id,
            'download_id' => $download->id,
        ]);

        return [
            'key'                      => $keyBase64,
            'iv'                       => $lesson->asset->iv,
            'segment_prefix'           => $lesson->asset->segment_prefix,
            'expires_at'               => $licenseExpiresAt->toIso8601String(),
            'offline_grace_expires_at' => $offlineGraceEnds->toIso8601String(),
            'watermark'                => sprintf('User:%d | Device:%s', $user->id, $this->maskDevice($deviceSession->device_id)),
        ];
    }

    public function markDownloadComplete(Lesson $lesson, User $user, DeviceSession $deviceSession, array $payload): StudentDownload
    {
        $download = $this->findDownloadOrFail($lesson, $user, $deviceSession);

        if ($download->isRevoked()) {
            throw new AuthorizationException('Download access revoked for this device.');
        }

        $now = Carbon::now();

        $updates = [
            'last_seen_at'     => $now,
            'downloaded_at'    => $now,
            'bytes_downloaded' => $payload['bytes_downloaded'],
            'bytes_total'      => $payload['bytes_total'] ?? $download->bytes_total,
            'checksum'         => $payload['checksum'] ?? $download->checksum,
            'network_state'    => $payload['network_state'] ?? null,
            'notes'            => $payload['notes'] ?? null,
        ];

        if (! empty($payload['checksum'])) {
            $updates['checksum_verified_at'] = $now;
        }

        $download->forceFill($updates)->save();

        LoggingService::logSecurityEvent('lesson_download_completed', [
            'user_id'   => $user->id,
            'lesson_id' => $lesson->id,
            'device_id' => $deviceSession->device_id,
            'bytes'     => $payload['bytes_downloaded'],
        ]);

        return $download->fresh();
    }

    public function assertLessonAccess(Lesson $lesson, User $user): void
    {
        if (! $lesson->is_published || ! $lesson->module || ! $lesson->module->is_published) {
            throw new AuthorizationException('Lesson is unavailable.');
        }

        if (! $this->userHasActiveEnrollment($user, $lesson)) {
            throw new AuthorizationException('You are not entitled to download this lesson.');
        }
    }

    public function assertDeviceIntegrity(DeviceSession $deviceSession): void
    {
        $info = $deviceSession->device_info ?? [];
        if (! is_array($info)) {
            $info = [];
        }

        $isCompromised = ($info['is_rooted'] ?? false)
            || ($info['is_jailbroken'] ?? false)
            || ($info['is_emulator'] ?? false);

        if ($isCompromised) {
            throw new AuthorizationException('Device integrity checks failed.');
        }
    }

    private function userHasActiveEnrollment(User $user, Lesson $lesson): bool
    {
        return $user->enrollments()
            ->where('module_id', $lesson->module_id)
            ->where('status', '!=', 'revoked')
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', Carbon::now());
            })
            ->exists();
    }

    private function getOrCreateDownload(Lesson $lesson, User $user, DeviceSession $deviceSession): StudentDownload
    {
        return StudentDownload::firstOrCreate(
            [
                'user_id'   => $user->id,
                'lesson_id' => $lesson->id,
                'device_id' => $deviceSession->device_id,
            ],
            [
                'bytes_total' => $lesson->asset && $lesson->asset->file_size_mb
                    ? ((int) $lesson->asset->file_size_mb) * 1024 * 1024
                    : null,
            ]
        );
    }

    private function findDownloadOrFail(Lesson $lesson, User $user, DeviceSession $deviceSession): StudentDownload
    {
        return StudentDownload::query()
            ->where('user_id', $user->id)
            ->where('lesson_id', $lesson->id)
            ->where('device_id', $deviceSession->device_id)
            ->firstOrFail();
    }

    private function buildManifestUrl(LessonAsset $asset): array
    {
        $ttlMinutes = max(1, (int) Config::get('media.manifest_url_ttl_minutes', 5));
        $expiresAt  = Carbon::now()->addMinutes($ttlMinutes);

        // Return the Laravel API endpoint that proxies the manifest
        // This ensures the manifest URL works from outside the Docker network
        $url = rtrim(config('app.url'), '/') . '/api/lessons/' . $asset->lesson_id . '/manifest';

        return [
            'url'        => $url,
            'expires_at' => $expiresAt,
        ];
    }

    private function mintLicenseToken(Lesson $lesson, User $user, DeviceSession $deviceSession, StudentDownload $download): string
    {
        $secret = Config::get('media.license_jwt_secret');
        if (! $secret) {
            throw new RuntimeException('LICENSE_JWT_SECRET is not configured.');
        }

        $ttlDays   = $this->defaultLicenseTtlDays();
        $issuedAt  = Carbon::now();
        $expiresAt = $issuedAt->copy()->addDays($ttlDays);
        $jti       = (string) Str::uuid();

        $payload = [
            'iss' => config('app.url'),
            'sub' => "lesson-license:{$lesson->id}",
            'iat'       => $issuedAt->getTimestamp(),
            'nbf'       => $issuedAt->getTimestamp(),
            'exp'       => $expiresAt->getTimestamp(),
            'jti'       => $jti,
            'lesson_id' => $lesson->id,
            'user_id'   => $user->id,
            'device_id' => $deviceSession->device_id,
        ];

        $token = JWT::encode($payload, $secret, 'HS256');

        $download->forceFill([
            'license_token_hash' => $this->hashToken($token),
            'license_jti'        => $jti,
            'license_expires_at' => $expiresAt,
            'last_seen_at'       => $issuedAt,
        ])->save();

        return $token;
    }

    private function decodeLicenseToken(string $token): object
    {
        $secret = Config::get('media.license_jwt_secret');
        if (! $secret) {
            throw new RuntimeException('LICENSE_JWT_SECRET is not configured.');
        }

        return JWT::decode($token, new Key($secret, 'HS256'));
    }

    private function assertTokenMatchesContext(object $payload, Lesson $lesson, User $user, DeviceSession $deviceSession): void
    {
        $lessonId = (int) ($payload->lesson_id ?? 0);
        $userId   = (int) ($payload->user_id ?? 0);
        $deviceId = (string) ($payload->device_id ?? '');

        if ($lessonId !== $lesson->id || $userId !== $user->id || $deviceId !== $deviceSession->device_id) {
            throw new AuthorizationException('License token does not match this request context.');
        }
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    private function maskDevice(string $deviceId): string
    {
        if (strlen($deviceId) <= 4) {
            return $deviceId;
        }

        return str_repeat('*', max(0, strlen($deviceId) - 4)) . substr($deviceId, -4);
    }

    private function defaultLicenseTtlDays(): int
    {
        return max(1, (int) Config::get('media.default_license_ttl_days', 7));
    }

    private function offlineGraceDays(): int
    {
        return max(0, (int) Config::get('media.offline_grace_days', 7));
    }
}
