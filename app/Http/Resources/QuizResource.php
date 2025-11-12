<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuizResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'lesson_id'     => $this->lesson_id,
            'title'         => $this->title,
            'is_mandatory'  => $this->is_mandatory,
            'time_limit'    => $this->time_limit,
            'passing_score' => $this->passing_score,
            'is_published'  => $this->is_published,
            'published_at'  => $this->published_at,
            'created_at'    => $this->created_at,
            'updated_at'    => $this->updated_at,
            'questions'     => QuizQuestionResource::collection($this->whenLoaded('questions')),
        ];
    }
}
