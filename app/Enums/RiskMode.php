<?php

namespace App\Enums;

enum RiskMode: string
{
    case PERCENT = 'percent';
    case FIXED   = 'fixed';
}
