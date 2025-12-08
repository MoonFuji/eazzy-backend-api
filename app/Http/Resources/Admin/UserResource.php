<?php
namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'full_name'             => $this->full_name,
            'email'                 => $this->email,
            'university_name'       => $this->university_name,
            'faculty'               => $this->faculty,
            'study_level'           => $this->study_level,
            'phone'                 => $this->phone,
            'language'              => $this->language,
            'role'                  => $this->role,
            'is_active'             => $this->is_active,
            'email_verified_at'     => $this->email_verified_at?->toIso8601String(),
            'last_login_at'         => $this->last_login_at?->toIso8601String(),
            'created_at'            => $this->created_at->toIso8601String(),
            'updated_at'            => $this->updated_at->toIso8601String(),

            // Counts (when loaded)
            'enrollments_count'     => $this->whenCounted('enrollments'),
            'device_sessions_count' => $this->whenCounted('deviceSessions'),
            'activity_logs_count'   => $this->whenCounted('activityLogs'),

            // Relations (when loaded)
            'enrollments'           => EnrollmentResource::collection($this->whenLoaded('enrollments')),
            'device_sessions'       => DeviceSessionResource::collection($this->whenLoaded('deviceSessions')),
        ];
    }
}
