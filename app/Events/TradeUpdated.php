<?php

namespace App\Events;

use App\Models\Trade;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TradeUpdated
{
    use Dispatchable, SerializesModels;

    /**
     * @param  Trade  $trade  Trade yang baru dibuat, diupdate, atau dihapus
     * @param  string  $action  Aksi yang terjadi: 'created' | 'updated' | 'deleted'
     */
    public function __construct(
        public readonly Trade $trade,
        public readonly string $action,
    ) {}
}
