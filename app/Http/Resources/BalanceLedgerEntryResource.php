<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BalanceLedgerEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'portfolio_id' => $this->portfolio_id,
            'trade_id' => $this->trade_id,
            'delta' => (float) $this->delta,
            'balance_before' => $this->balance_before !== null ? (float) $this->balance_before : null,
            'balance_after' => $this->balance_after !== null ? (float) $this->balance_after : null,
            'source' => $this->source,
            'note' => $this->note,
            'warning' => $this->warning,
            'occurred_at' => $this->occurred_at?->toISOString(),
            'portfolio' => $this->whenLoaded('portfolio', fn () => [
                'id' => $this->portfolio->id,
                'name' => $this->portfolio->name,
                'currency' => $this->portfolio->currency,
            ]),
            'trade' => $this->whenLoaded('trade', fn () => [
                'id' => $this->trade->id,
                'symbol' => $this->trade->symbol,
                'type' => $this->trade->type,
                'profit_loss' => $this->trade->profit_loss !== null ? (float) $this->trade->profit_loss : null,
                'closed_at' => $this->trade->closed_at?->toISOString(),
            ]),
        ];
    }
}
