<?php

namespace App\Services;

use App\Models\Portfolio;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class MQ5Service
{
    /**
     * Get the latest payload for a specific portfolio.
     */
    public function getPayload(Portfolio $portfolio): array
    {
        $raw = Cache::get("mt5_payload_{$portfolio->id}");

        return $this->parsePayload($raw);
    }

    /**
     * Get payload for the current authenticated user's default portfolio.
     */
    public function currentPayload(): array
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return $this->emptyPayload();
        }

        $portfolio = $user->portfolios()->where('is_default', true)->first();
        if (! $portfolio) {
            return $this->emptyPayload();
        }

        return $this->getPayload($portfolio);
    }

    /**
     * Quick access to check if MT5 is currently connected (sending fresh data).
     */
    public function isConnected(): bool
    {
        return $this->currentPayload()['connected'] ?? false;
    }

    /**
     * Get account information.
     */
    public function account(): object
    {
        return (object) ($this->currentPayload()['account'] ?? []);
    }

    /**
     * Get open positions.
     */
    public function positions(): array
    {
        return $this->currentPayload()['positions'] ?? [];
    }

    /**
     * Get market symbols/prices.
     */
    public function symbols(): array
    {
        return $this->currentPayload()['symbols'] ?? [];
    }

    /**
     * Parse raw cache payload into a clean structure.
     */
    protected function parsePayload(?array $raw): array
    {
        if (empty($raw) || empty($raw['payload'])) {
            return $this->emptyPayload();
        }

        $payload = $raw['payload'];
        $timestamp = $raw['timestamp'] ?? null;

        // MQ5 dianggap offline (stale) jika tidak ada update dalam 5 detik
        // (Kita longgarkan sedikit dari 2 detik ke 5 detik agar lebih stabil di UI)
        $isStale = false;
        if ($timestamp) {
            $lastUpdate = Carbon::parse($timestamp);
            $isStale = $lastUpdate->diffInSeconds(now()) > 5;
        }

        $account = $payload['account'] ?? [
            'balance' => $payload['balance'] ?? null,
            'equity' => $payload['equity'] ?? null,
            'profit' => $payload['profit'] ?? null,
            'currency' => $payload['currency'] ?? 'USD',
        ];

        return [
            'connected' => ! $isStale,
            'is_stale' => $isStale,
            'timestamp' => $timestamp,
            'account' => $account,
            'positions' => $payload['positions'] ?? [],
            'symbols' => $payload['symbols'] ?? [],
            'history' => $payload['history'] ?? [],
            'pending_orders' => $payload['orders'] ?? [],
        ];
    }

    /**
     * Default empty structure.
     */
    protected function emptyPayload(): array
    {
        return [
            'connected' => false,
            'is_stale' => false,
            'timestamp' => null,
            'account' => [
                'balance' => null,
                'equity' => null,
                'profit' => null,
                'currency' => 'USD',
            ],
            'positions' => [],
            'symbols' => [],
            'history' => [],
            'pending_orders' => [],
        ];
    }
}
