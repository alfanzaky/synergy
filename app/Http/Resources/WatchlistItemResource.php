<?php

namespace App\Http\Resources;

use App\Models\SymbolSpec;
use App\Services\Symbols\SymbolSpecPayloadPresenter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WatchlistItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $baseSymbol = $this->baseSymbol();
        $brokerSpec = $this->relationLoaded('resolvedBrokerSpec') ? $this->getRelation('resolvedBrokerSpec') : null;
        $brokerSpecMatch = $this->broker_spec_match ?? 'missing';
        $presenter = app(SymbolSpecPayloadPresenter::class);
        $status = $presenter->status($brokerSpec);
        $canonicalSymbol = $brokerSpec?->canonical_symbol ?: ($baseSymbol !== '' ? SymbolSpec::canonicalize($baseSymbol) : null);

        return [
            'id' => $this->id,
            'watchlist_id' => $this->watchlist_id,
            'symbol' => $baseSymbol,
            'display_symbol' => $brokerSpec?->symbol_original ?: $baseSymbol,
            'canonical_symbol' => $canonicalSymbol,
            'is_pinned' => (bool) $this->is_pinned,
            'notes' => $this->notes,
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),

            // Metadata Tambahan dari relasi Symbol
            'name' => $this->symbol->name ?? null,
            'type' => $this->symbol->type ?? 'unknown',
            'source' => $this->symbol->source ?? 'unknown',
            'source_logo' => $this->symbol->source_logo ?? null,
            'api_ticker' => $this->symbol->api_ticker ?? null,
            'price' => $this->symbol->price ?? null,
            'change_24h' => $this->symbol->change_24h ?? null,

            // Broker-aware symbol specs from MT5 / broker payload.
            'broker_spec_status' => $status->value,
            'broker_spec_status_label' => $status->label(),
            'broker_spec_tone' => $status->tone(),
            'broker_spec_match' => $brokerSpecMatch,
            'broker_spec' => $presenter->payload($brokerSpec),
        ];
    }

    private function baseSymbol(): string
    {
        if (is_object($this->symbol) && isset($this->symbol->symbol)) {
            return (string) $this->symbol->symbol;
        }

        return is_string($this->symbol) ? $this->symbol : '';
    }
}
