<?php

namespace App\Enums;

/**
 * Access level for data and content.
 */
enum AccessLevel: string
{
    case Public = 'public';
    case Registered = 'registered';
    case Researcher = 'researcher';
    case Partner = 'partner';
    case Restricted = 'restricted';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Public',
            self::Registered => 'Registered Users',
            self::Researcher => 'Researchers',
            self::Partner => 'Partners',
            self::Restricted => 'Restricted',
        };
    }
}

