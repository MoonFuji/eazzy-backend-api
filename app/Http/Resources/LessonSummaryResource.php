<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Lesson */
class LessonSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'module_id'        => $this->module_id,
            'title'            => $this->title,
            'slug'             => $this->slug,
            'content_type'     => $this->content_type,
            'summary'          => $this->summary,
            'duration_minutes' => $this->duration_minutes,
            'order_index'      => $this->order_index,
            'is_published'     => $this->is_published,
        ];
    }
}
