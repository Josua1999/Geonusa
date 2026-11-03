<?php

namespace App\Enums;

/**
 * Data verification status for provenance tracking.
 */
enum VerificationStatus: string
{
    case Official = 'official';
    case Verified = 'verified';
    case Reviewed = 'reviewed';
    case Unverified = 'unverified';
    case Estimated = 'estimated';
    case Conceptual = 'conceptual';
    case Restricted = 'restricted';

    public function label(): string
    {
        return match ($this) {
            self::Official => 'Official',
            self::Verified => 'Verified',
            self::Reviewed => 'Reviewed',
            self::Unverified => 'Unverified',
            self::Estimated => 'Estimated',
            self::Conceptual => 'Conceptual',
            self::Restricted => 'Restricted',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Official => '#004D31',
            self::Verified => '#16a34a',
            self::Reviewed => '#3b82f6',
            self::Unverified => '#f59e0b',
            self::Estimated => '#f97316',
            self::Conceptual => '#8b5cf6',
            self::Restricted => '#ef4444',
        };
    }
}

