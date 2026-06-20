<?php

namespace App\Enums;

enum RiskStatus: string
{
    case SAFE    = 'safe';
    case CAUTION = 'caution';
    case BLOCKED = 'blocked';
}
