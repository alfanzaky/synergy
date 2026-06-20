<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'balance' => (float) data_get($this->resource, 'balance', 0),
            'equity' => (float) data_get($this->resource, 'equity', 0),
            'total_pnl' => (float) data_get($this->resource, 'total_pnl', 0),
            'floating_pnl' => (float) data_get($this->resource, 'floating_pnl', 0),
            'withdrawals' => (float) data_get($this->resource, 'withdrawals', 0),
            'currency' => data_get($this->resource, 'currency', 'USD'),
            'portfolio_id' => data_get($this->resource, 'portfolio_id'),
            'connection_type' => data_get($this->resource, 'connection_type', 'manual'),
            'connection_status' => data_get($this->resource, 'connection_status', 'disconnected'),
            'last_sync_at' => data_get($this->resource, 'last_sync_at'),
            'is_connected' => data_get($this->resource, 'is_connected', false),
        ];
    }
}
