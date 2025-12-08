<?php
namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'user_id'     => $this->user_id,
            'module_id'   => $this->module_id,
            'status'      => $this->status,
            'enrolled_at' => $this->enrolled_at?->toIso8601String(),
            'expires_at'  => $this->expires_at?->toIso8601String(),
            'is_expired'  => $this->expires_at ? $this->expires_at->isPast() : false,
            'created_at'  => $this->created_at->toIso8601String(),
            'updated_at'  => $this->updated_at->toIso8601String(),

            // Relations (when loaded)
            'user'        => $this->whenLoaded('user', fn() => [
                'id'        => $this->user->id,
                'full_name' => $this->user->full_name,
                'email'     => $this->user->email,
            ]),
            'module'      => $this->whenLoaded('module', fn() => [
                'id'    => $this->module->id,
                'title' => $this->module->title,
                'slug'  => $this->module->slug,
            ]),
        ];
    }
}
