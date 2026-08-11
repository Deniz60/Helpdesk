<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'subject'     => $this->subject,
            'description' => $this->description,
            'status'      => [
                'value' => $this->status?->value,
                'label' => $this->status?->label(),
            ],
            'priority'    => [
                'value' => $this->priority?->value,
                'label' => $this->priority?->label(),
            ],
            'category'    => new CategoryResource($this->whenLoaded('category')),
            'customer'    => new UserResource($this->whenLoaded('customer')),
            'agent'       => new UserResource($this->whenLoaded('agent')),
            'created_at'  => $this->created_at?->toIso8601String(),
            'updated_at'  => $this->updated_at?->toIso8601String(),
        ];
    }
}
