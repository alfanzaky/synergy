<?php

namespace App\Jobs;

use App\Models\Mt5RawEvent;
use App\Services\MetaTrader\BootstrapSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BootstrapSyncJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [5, 15, 30];

    public int $rawEventId;

    public function __construct(int $rawEventId)
    {
        $this->rawEventId = $rawEventId;
    }

    public function handle(BootstrapSyncService $bootstrapSync): void
    {
        $rawEvent = Mt5RawEvent::findOrFail($this->rawEventId);
        $bootstrapSync->process($rawEvent);
    }
}
