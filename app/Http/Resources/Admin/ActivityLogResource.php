<?php
namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'user_id'      => $this->user_id,
            'action'       => $this->action,
            'subject_type' => $this->subject_type,
            'subject_id'   => $this->subject_id,
            'metadata'     => $this->metadata,
            'ip'           => $this->ip,
            'user_agent'   => $this->user_agent,
            'created_at'   => $this->created_at->toIso8601String(),

            // Relations (when loaded)
            'user'         => $this->whenLoaded('user', fn() => [
                'id'        => $this->user->id,
                'full_name' => $this->user->full_name,
                'email'     => $this->user->email,
            ]),
        ];
    }
}
