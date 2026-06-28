<?php

namespace App\Services\MetaTrader;

use App\Events\MT5DataStreamed;
use App\Models\PendingOrder;
use App\Models\Portfolio;
use Carbon\Carbon;

class PendingOrderSyncService
{
    /**
     * Synchronize pending orders from MT5 payload into the database.
     */
    public function sync(Portfolio $portfolio, array $orders): void
    {
        if (empty($orders)) {
            // Delete all pending orders for this portfolio
            PendingOrder::where('portfolio_id', $portfolio->id)->delete();

            return;
        }

        $activeTickets = [];
        $now = now();

        foreach ($orders as $order) {
            $ticket = (string) ($order['ticket'] ?? '');
            if (! $ticket) {
                continue;
            }

            $activeTickets[] = $ticket;

            PendingOrder::updateOrCreate(
                [
                    'portfolio_id' => $portfolio->id,
                    'ticket' => $ticket,
                ],
                [
                    'user_id' => $portfolio->user_id,
                    'symbol' => strtoupper($order['symbol'] ?? ''),
                    'type' => strtolower($order['type'] ?? ''),
                    'volume' => (float) ($order['volume'] ?? 0),
                    'price_order' => (float) ($order['price_order'] ?? 0),
                    'price_current' => (float) ($order['price_current'] ?? 0),
                    'sl' => (float) ($order['sl'] ?? 0),
                    'tp' => (float) ($order['tp'] ?? 0),
                    'placed_at' => isset($order['time_setup'])
                        ? Carbon::createFromTimestampUTC((int) $order['time_setup'])
                        : $now,
                ]
            );
        }

        // Delete any pending order that is no longer active
        PendingOrder::where('portfolio_id', $portfolio->id)
            ->whereNotIn('ticket', $activeTickets)
            ->delete();
    }

    /**
     * Broadcast pending orders updates to the frontend.
     */
    public function broadcast(Portfolio $portfolio, array $data): void
    {
        if (! isset($data['orders'])) {
            return;
        }

        $orders = collect($data['orders'])->map(fn ($o) => [
            'ticket' => $o['ticket'] ?? null,
            'symbol' => $o['symbol'] ?? null,
            'type' => strtolower($o['type'] ?? ''),
            'volume' => (float) ($o['volume'] ?? 0),
            'price_order' => (float) ($o['price_order'] ?? 0),
            'price_current' => (float) ($o['price_current'] ?? 0),
            'sl' => (float) ($o['sl'] ?? 0),
            'tp' => (float) ($o['tp'] ?? 0),
            'time_setup' => (int) ($o['time_setup'] ?? 0),
        ])->values()->all();

        MT5DataStreamed::dispatch($portfolio->id, 'trades', [
            'pending_orders' => $orders,
            'broker_sequence' => $data['broker_sequence'] ?? 0,
            'broker_timestamp_ms' => $data['broker_timestamp_ms'] ?? 0,
        ]);
    }
}
