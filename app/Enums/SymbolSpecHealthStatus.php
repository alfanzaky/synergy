<?php

namespace App\Enums;

enum SymbolSpecHealthStatus: string
{
    case SYNCED = 'synced';
    case MISSING = 'missing';
    case STALE = 'stale';
    case UNUSED = 'unused';

    public function label(): string
    {
        return match ($this) {
            self::SYNCED => 'Synced',
            self::MISSING => 'Missing',
            self::STALE => 'Stale',
            self::UNUSED => 'Unused',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::SYNCED => 'success',
            self::MISSING => 'danger',
            self::STALE => 'warning',
            self::UNUSED => 'muted',
        };
    }
}
