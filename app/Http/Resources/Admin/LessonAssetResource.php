<?php
namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonAssetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'lesson_id'        => $this->lesson_id,
            'manifest_path'    => $this->manifest_path,
            'segment_prefix'   => $this->segment_prefix,
            'iv'               => $this->iv,
            'duration_seconds' => $this->duration_seconds,
            'duration_minutes' => round($this->duration_seconds / 60, 1),
            'file_size_mb'     => $this->file_size_mb,
            'checksum'         => $this->checksum,
            'transcode_status' => $this->transcode_status,
            'source_path'      => $this->source_path,
            'thumbnail_path'   => $this->thumbnail_path,
            'segment_count'    => $this->segment_count,
            'transcode_log'    => $this->transcode_log,
            'created_at'       => $this->created_at->toIso8601String(),
            'updated_at'       => $this->updated_at->toIso8601String(),

            // Relations (when loaded)
            'lesson'           => $this->whenLoaded('lesson', fn() => [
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
