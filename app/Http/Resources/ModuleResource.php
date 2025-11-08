<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Module */
class ModuleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                         => $this->id,
            'title'                      => $this->title,
            'slug'                       => $this->slug,
            'subtitle'                   => $this->subtitle,
            'description'                => $this->description,
            'level'                      => $this->level,
            'semester'                   => $this->semester,
            'tags'                       => $this->tags,
            'estimated_duration_minutes' => $this->estimated_duration_minutes,
            'thumbnail_url'              => $this->thumbnail_url,
            'order_index'                => $this->order_index,
            'is_published'               => $this->is_published,
            'published_at'               => $this->published_at,
            'created_at'                 => $this->created_at,
            'updated_at'                 => $this->updated_at,
            'lessons'                    => LessonResource::collection($this->whenLoaded('lessons')),
            'offers'                     => OfferResource::collection($this->whenLoaded('offers')),
        ];
    }
}
