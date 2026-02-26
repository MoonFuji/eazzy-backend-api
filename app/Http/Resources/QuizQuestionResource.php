<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuizQuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'quiz_id'     => $this->quiz_id,
            'prompt'      => $this->prompt,
            'type'        => $this->type,
            'order_index' => $this->order_index,
            'created_at'  => $this->created_at,
            'updated_at'  => $this->updated_at,
            'options'     => QuizOptionResource::collection($this->whenLoaded('options')),
        ];
    }
}
