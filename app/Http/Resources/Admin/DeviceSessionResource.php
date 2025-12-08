<?php
namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'user_id'      => $this->user_id,
            'device_id'    => $this->device_id,
            'device_name'  => $this->device_name,
            'device_info'  => $this->device_info,
            'status'       => $this->status,
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
            'is_active'    => $this->status === 'active',
            'token_id'     => $this->token_id,
            'created_at'   => $this->created_at->toIso8601String(),
            'updated_at'   => $this->updated_at->toIso8601String(),

            // Relations (when loaded)
            'user'         => $this->whenLoaded('user', fn() => [
                'id'        => $this->user->id,
                'full_name' => $this->user->full_name,
                'email'     => $this->user->email,
            ]),
        ];
    }
}
