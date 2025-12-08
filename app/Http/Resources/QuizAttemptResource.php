<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuizAttemptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'quiz_id'      => $this->quiz_id,
            'student_id'   => $this->student_id,
            'status'       => $this->status,
            'score'        => $this->score,
            'started_at'   => $this->started_at,
            'submitted_at' => $this->submitted_at,
            'created_at'   => $this->created_at,
            'updated_at'   => $this->updated_at,
            'answers'      => $this->whenLoaded('answers'),
        ];
    }
}
