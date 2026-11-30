<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\View\Components\DateTime;
use Webmozart\Assert\Assert;

test('display date time is the time in the configured display timezone and format', function (): void {
    $displayTimezone = fake()->timezone();
    $displayDateTimeFormat = Assert::string(fake()->randomElement(['d-m-Y H:i', 'D j M Y, H:i', 'Y-m-d H:i:s']));
    $this->setConfiguration('compass.display_timezone', $displayTimezone);
    $this->setConfiguration('compass.display_date_time_format', $displayDateTimeFormat);
    $time = CarbonImmutable::instance(fake()->dateTime());

    $dateTimeComponent = $this->application()->make(DateTime::class, ['time' => $time]);

    expect($dateTimeComponent->displayDateTime)
        ->toBe($time->setTimezone($displayTimezone)->format($displayDateTimeFormat));
});
