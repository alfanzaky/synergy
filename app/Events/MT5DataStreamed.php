<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MT5DataStreamed implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Dedicated broadcast queue agar tidak memblokir SyncMT5DataJob di queue 'default'.
     */
    public string $broadcastQueue = 'broadcast';

    /**
     * @param  int  $portfolioId  ID portfolio pemilik data
     * @param  string  $type  Jenis data: 'account' | 'trades' | 'prices'
     * @param  array  $payload  Data aktual yang akan dikirim ke frontend
     */
    public function __construct(
        private readonly int $portfolioId,
        private readonly string $type,
        private readonly array $payload,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('portfolio-'.$this->portfolioId.'-'.$this->type),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'mt5.updated';
    }

    /**
     * Data yang dikirimkan ke WebSocket client.
     *
     * Mendefinisikan secara eksplisit agar tidak ada property internal
     * class yang ikut terserialkan secara tidak sengaja.
     *
     * @return array{type: string, payload: array}
     */
    public function broadcastWith(): array
    {
        return [
            'type' => $this->type,
            'payload' => $this->payload,
        ];
    }
}
