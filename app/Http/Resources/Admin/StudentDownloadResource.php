<?php
namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentDownloadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'user_id'              => $this->user_id,
            'lesson_id'            => $this->lesson_id,
            'device_id'            => $this->device_id,
            'license_expires_at'   => $this->license_expires_at?->toIso8601String(),
            'is_expired'           => $this->license_expires_at ? $this->license_expires_at->isPast() : false,
            'last_seen_at'         => $this->last_seen_at?->toIso8601String(),
            'downloaded_at'        => $this->downloaded_at?->toIso8601String(),
            'checksum_verified_at' => $this->checksum_verified_at?->toIso8601String(),
            'bytes_downloaded'     => $this->bytes_downloaded,
            'bytes_total'          => $this->bytes_total,
            'download_progress'    => $this->bytes_total > 0
                ? round($this->bytes_downloaded / $this->bytes_total * 100, 1)
                : 0,
            'revoked_at'           => $this->revoked_at?->toIso8601String(),
            'is_revoked'           => (bool) $this->revoked_at,
            'revocation_reason'    => $this->revocation_reason,
            'checksum'             => $this->checksum,
            'notes'                => $this->notes,
            'network_state'        => $this->network_state,
            'created_at'           => $this->created_at->toIso8601String(),
            'updated_at'           => $this->updated_at->toIso8601String(),

            // Relations (when loaded)
            'user'                 => $this->whenLoaded('user', fn() => [
                'id'        => $this->user->id,
                'full_name' => $this->user->full_name,
                'email'     => $this->user->email,
            ]),
            'lesson'               => $this->whenLoaded('lesson', fn() => [
                'id'     => $this->lesson->id,
                'title'  => $this->lesson->title,
                'module' => $this->lesson->relationLoaded('module') ? [
                    'id'    => $this->lesson->module->id,
                    'title' => $this->lesson->module->title,
                ] : null,
            ]),
        ];
    }
}
