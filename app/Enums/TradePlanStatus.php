<?php

namespace App\Enums;

enum TradePlanStatus: string
{
    // Legacy statuses (kept for backward-compat)
    case DRAFT     = 'draft';
    case PLANNED   = 'planned';
    case EXECUTED  = 'executed';
    case CANCELLED = 'cancelled';
    case EXPIRED   = 'expired';

    // New guided-planner statuses
    case WATCHING = 'watching';   // Bias = not_sure, monitoring
    case WAITING  = 'waiting';    // Plan complete, waiting for trigger
    case READY    = 'ready';      // Trigger confirmed, ready to execute
    case INVALID  = 'invalid';    // Invalidation condition hit
}
