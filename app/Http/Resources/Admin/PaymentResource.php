<?php
namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'user_id'      => $this->user_id,
            'offer_id'     => $this->offer_id,
            'amount_cents' => $this->amount_cents,
            'amount'       => number_format($this->amount_cents / 100, 2),
            'provider'     => $this->provider,
            'reference'    => $this->reference,
            'status'       => $this->status,
            'paid_at'      => $this->paid_at?->toIso8601String(),
            'meta'         => $this->meta,
            'created_at'   => $this->created_at->toIso8601String(),
            'updated_at'   => $this->updated_at->toIso8601String(),

            // Relations (when loaded)
            'user'         => $this->whenLoaded('user', fn() => [
                'id'        => $this->user->id,
                'full_name' => $this->user->full_name,
                'email'     => $this->user->email,
            ]),
            'offer'        => $this->whenLoaded('offer', fn() => [
                'id'         => $this->offer->id,
                'name'       => $this->offer->name,
                'level'      => $this->offer->level,
                'offer_type' => $this->offer->offer_type,
            ]),
        ];
    }
}
