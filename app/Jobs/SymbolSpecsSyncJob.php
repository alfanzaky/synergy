<?php

namespace App\Jobs;

use App\Models\Mt5RawEvent;
use App\Services\MetaTrader\SymbolSpecsSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SymbolSpecsSyncJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public int $rawEventId;

    public function __construct(int $rawEventId)
    {
        $this->rawEventId = $rawEventId;
    }

    public function handle(SymbolSpecsSyncService $symbolSpecsSync): void
    {
        $rawEvent = Mt5RawEvent::findOrFail($this->rawEventId);
        $symbolSpecsSync->process($rawEvent);
    }
}
