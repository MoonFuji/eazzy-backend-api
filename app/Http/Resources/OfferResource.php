<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Offer */
class OfferResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'level'          => $this->level,
            'type'           => $this->offer_type,
            'semester'       => $this->semester,
            'price_cents'    => $this->price_cents,
            'modules_count'  => $this->whenCounted('modules'),
            'modules_titles' => $this->whenLoaded('modules', fn() => $this->modules->pluck('title')->values()->all()),
            'created_at'     => $this->created_at,
            'updated_at'     => $this->updated_at,
        ];
    }
}
