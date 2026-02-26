<?php
namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentProgressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $durationMinutes = $this->lesson?->duration_minutes ?? 0;
        $watchedPct      = $durationMinutes > 0
            ? round($this->watched_seconds / ($durationMinutes * 60) * 100, 1)
            : 0;

        return [
            'id'              => $this->id,
            'user_id'         => $this->user_id,
            'lesson_id'       => $this->lesson_id,
            'watched_seconds' => $this->watched_seconds,
            'watched_pct'     => $watchedPct,
            'status'          => $this->status,
            'last_viewed_at'  => $this->last_viewed_at?->toIso8601String(),
            'created_at'      => $this->created_at->toIso8601String(),
            'updated_at'      => $this->updated_at->toIso8601String(),

            // Relations (when loaded)
            'user'            => $this->whenLoaded('user', fn() => [
                'id'        => $this->user->id,
                'full_name' => $this->user->full_name,
                'email'     => $this->user->email,
            ]),
            'lesson'          => $this->whenLoaded('lesson', fn() => [
                'id'               => $this->lesson->id,
                'title'            => $this->lesson->title,
                'duration_minutes' => $this->lesson->duration_minutes,
                'module'           => $this->lesson->relationLoaded('module') ? [
                    'id'    => $this->lesson->module->id,
                    'title' => $this->lesson->module->title,
                ] : null,
            ]),
        ];
    }
}
