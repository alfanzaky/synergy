<?php

namespace App\Events;

use App\Models\Portfolio;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PortfolioFinancialSnapshotUpdated
 *
 * Single Source of Truth untuk state finansial portfolio.
 * Menggabungkan Ledger (Balance) dan Valuation (Equity) dalam satu paket atomik.
 * Menghindari fenomena 'Anomali Saldo' akibat pengiriman event yang terpisah.
 */
class PortfolioFinancialSnapshotUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Portfolio $portfolio,
        public float $balance,
        public float $equity,
        public int $timestamp,
        public string $source = 'mt5',
        public int $brokerSequence = 0
    ) {}

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('portfolio-'.$this->portfolio->id),
        ];
    }

    /**
     * Nama event di frontend: 'financial.snapshot'
     */
    public function broadcastAs(): string
    {
        return 'financial.snapshot';
    }

    /**
     * Data yang dikirim ke frontend.
     */
    public function broadcastWith(): array
    {
        return [
            'portfolio_id' => $this->portfolio->id,
            'balance' => $this->balance,
            'equity' => $this->equity,
            'timestamp' => $this->timestamp,
            'source' => $this->source,
            'broker_sequence' => $this->brokerSequence,
        ];
    }
}
