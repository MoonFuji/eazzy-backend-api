<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Lesson */
class LessonResource extends JsonResource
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
            'body'             => $this->body,
            'video_url'        => $this->video_url,
            'metadata'         => $this->metadata,
            'duration_minutes' => $this->duration_minutes,
            'order_index'      => $this->order_index,
            'is_published'     => $this->is_published,
            'published_at'     => $this->published_at,
            'created_at'       => $this->created_at,
            'updated_at'       => $this->updated_at,
            'module'           => $this->whenLoaded('module', fn() => [
                'id'    => $this->module->id,
                'title' => $this->module->title,
                'slug'  => $this->module->slug,
            ]),
            'resources'        => LessonAttachmentResource::collection($this->whenLoaded('resources')),
            'download'         => $this->when(isset($this->download_bundle), fn() => $this->download_bundle),
        ];
    }
}
