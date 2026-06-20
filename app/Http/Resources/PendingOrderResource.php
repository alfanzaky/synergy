<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PendingOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket' => $this->ticket,
            'symbol' => $this->symbol,
            'type' => $this->type,
            'volume' => (float) $this->volume,
            'price_order' => (float) $this->price_order,
            'price_current' => (float) $this->price_current,
            'sl' => $this->sl ? (float) $this->sl : null,
            'tp' => $this->tp ? (float) $this->tp : null,
            'placed_at' => $this->placed_at?->toISOString(),
            'portfolio' => [
                'id' => $this->portfolio->id,
                'name' => $this->portfolio->name,
                'currency' => $this->portfolio->currency,
            ],
        ];
    }
}
