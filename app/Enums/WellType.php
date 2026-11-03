<?php

namespace App\Enums;

/**
 * Well types in a geothermal field.
 */
enum WellType: string
{
    case Exploration = 'exploration';
    case Delineation = 'delineation';
    case Production = 'production';
    case Injection = 'injection';
    case Monitoring = 'monitoring';

    public function label(): string
    {
        return match ($this) {
            self::Exploration => 'Exploration',
            self::Delineation => 'Delineation',
            self::Production => 'Production',
            self::Injection => 'Injection',
            self::Monitoring => 'Monitoring',
        };
    }
}

