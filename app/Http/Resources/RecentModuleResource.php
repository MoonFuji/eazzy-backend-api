<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property array{module:mixed,lesson:mixed,progress:mixed} $resource
 */
class RecentModuleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        $payload  = (object) $this->resource;
        $module   = $payload->module ?? null;
        $lesson   = $payload->lesson ?? null;
        $progress = $payload->progress ?? null;

        $lastViewedAt = $progress?->last_viewed_at ?? $progress?->updated_at;

        return [
            'module'         => $module ? ModuleSummaryResource::make($module) : null,
            'last_lesson'    => $lesson ? LessonSummaryResource::make($lesson) : null,
            'last_viewed_at' => $lastViewedAt?->toIso8601String(),
        ];
    }
}
