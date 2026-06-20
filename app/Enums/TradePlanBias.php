<?php

namespace App\Enums;

enum TradePlanBias: string
{
    case BULLISH  = 'bullish';
    case BEARISH  = 'bearish';
    case NEUTRAL  = 'neutral';
    case SIDEWAYS = 'sideways';
    case NOT_SURE = 'not_sure';
}
