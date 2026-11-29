<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\ScheduleFrequency;

test('minutes is the interval of the frequency', function (ScheduleFrequency $scheduleFrequency, int $minutes): void {
    $intervalMinutes = $scheduleFrequency->minutes();

    expect($intervalMinutes)
        ->toBe($minutes);
})->with([
    'every five minutes' => [ScheduleFrequency::EVERY_FIVE_MINUTES, 5],
    'every fifteen minutes' => [ScheduleFrequency::EVERY_FIFTEEN_MINUTES, 15],
    'every thirty minutes' => [ScheduleFrequency::EVERY_THIRTY_MINUTES, 30],
    'hourly' => [ScheduleFrequency::HOURLY, 60],
    'daily' => [ScheduleFrequency::DAILY, 1440],
    'weekly' => [ScheduleFrequency::WEEKLY, 10080],
]);
