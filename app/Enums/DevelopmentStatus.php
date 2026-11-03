<?php

namespace App\Enums;

/**
 * WKP Development Status.
 */
enum DevelopmentStatus: string
{
    case Identification = 'identification';
    case PreliminarySurvey = 'preliminary_survey';
    case Exploration = 'exploration';
    case FeasibilityStudy = 'feasibility_study';
    case Development = 'development';
    case Construction = 'construction';
    case Operation = 'operation';
    case Inactive = 'inactive';
    case Unverified = 'unverified';

    public function label(): string
    {
        return match ($this) {
            self::Identification => 'Identification',
            self::PreliminarySurvey => 'Preliminary Survey',
            self::Exploration => 'Exploration',
            self::FeasibilityStudy => 'Feasibility Study',
            self::Development => 'Development',
            self::Construction => 'Construction',
            self::Operation => 'Operation',
            self::Inactive => 'Inactive',
            self::Unverified => 'Unverified',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Identification => '#8b5cf6',
            self::PreliminarySurvey => '#3b82f6',
            self::Exploration => '#f59e0b',
            self::FeasibilityStudy => '#f97316',
            self::Development => '#21C284',
            self::Construction => '#11D876',
            self::Operation => '#004D31',
            self::Inactive => '#69756D',
            self::Unverified => '#ef4444',
        };
    }
}

