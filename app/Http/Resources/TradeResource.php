<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TradeResource extends JsonResource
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
            'user_id' => $this->user_id,
            'portfolio_id' => $this->portfolio_id,
            'external_id' => $this->external_id,
            'symbol' => $this->symbol,
            'type' => $this->type,
            'volume' => (float) $this->volume,
            'entry_price' => (float) $this->entry_price,
            'sl' => $this->sl ? (float) $this->sl : null,
            'tp' => $this->tp ? (float) $this->tp : null,
            'exit_price' => $this->exit_price ? (float) $this->exit_price : null,
            'status' => $this->status,
            'profit_loss' => $this->profit_loss !== null ? (float) $this->profit_loss : null,
            'opened_at' => $this->opened_at->toISOString(),
            'closed_at' => $this->closed_at?->toISOString(),
            'notes' => $this->notes,
            'reviewed' => $this->when(isset($this->trade_reviews_count), fn () => (int) $this->trade_reviews_count > 0),
            'needs_review' => $this->when(isset($this->trade_reviews_count), fn () => $this->isClosed() && (int) $this->trade_reviews_count === 0),
            'portfolio' => new PortfolioResource($this->whenLoaded('portfolio')),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
