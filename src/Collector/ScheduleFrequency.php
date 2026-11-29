<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

enum ScheduleFrequency
{
    case DAILY;
    case EVERY_FIFTEEN_MINUTES;
    case EVERY_FIVE_MINUTES;
    case EVERY_THIRTY_MINUTES;
    case HOURLY;
    case WEEKLY;

    public function minutes(): int
    {
        return match ($this) {
            self::EVERY_FIVE_MINUTES => 5,
            self::EVERY_FIFTEEN_MINUTES => 15,
            self::EVERY_THIRTY_MINUTES => 30,
            self::HOURLY => 60,
            self::DAILY => 1440,
            self::WEEKLY => 10080,
        };
    }
}
