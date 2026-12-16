<?php

namespace App\Enums;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

enum TimeseriesGranularity: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';

    public function periodStart(CarbonImmutable $date): CarbonImmutable
    {
        return match ($this) {
            self::Day => $date->startOfDay(),
            self::Week => $date->startOfWeek(CarbonInterface::MONDAY),
            self::Month => $date->startOfMonth(),
        };
    }

    public function nextPeriod(CarbonImmutable $periodStart): CarbonImmutable
    {
        return match ($this) {
            self::Day => $periodStart->addDay(),
            self::Week => $periodStart->addWeek(),
            self::Month => $periodStart->addMonthNoOverflow(),
        };
    }

    public function latestEnd(CarbonImmutable $from): CarbonImmutable
    {
        return match ($this) {
            self::Day => $from->addDays(91),
            self::Week => $from->addYears(2)->subDay(),
            self::Month => $from->addYears(5)->subDay(),
        };
    }
}
