<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\ScheduleFrequency;
use Maarheeze\Compass\Console\CheckMembershipsCommand;
use Maarheeze\Compass\Console\CheckSiteEndpointsCommand;
use Maarheeze\Compass\Console\CollectCommand;
use Maarheeze\Compass\Console\InspectSitesCommand;
use Maarheeze\Compass\Console\PruneHistoryCommand;
use Webmozart\Assert\Assert;

test('a collector of a source is scheduled as a collect command of that source and collector', function (): void {
    $source = fake()->slug();
    $collector = Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class)->value;
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => fake()->slug(),
            'schedule' => [
                $collector => Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class),
            ],
        ],
    ]);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledCollectEvent = new Collection($schedule->events())->sole(static function (Event $event): bool {
        return $event->command !== null && str_contains($event->command, CollectCommand::SIGNATURE);
    });

    expect($scheduledCollectEvent->command)
        ->toEndWith(sprintf("%s '%s' '%s'", CollectCommand::SIGNATURE, $source, $collector));
});

test('each collector in the schedule of each source is scheduled', function (): void {
    $this->setConfiguration('compass.sources', [
        fake()->unique()->slug() => [
            'driver' => fake()->slug(),
            'schedule' => [
                CollectorType::REPOSITORIES->value => Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class),
                CollectorType::PULL_REQUESTS->value => Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class),
            ],
        ],
        fake()->unique()->slug() => [
            'driver' => fake()->slug(),
            'schedule' => [
                CollectorType::SITES->value => Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class),
            ],
        ],
    ]);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledCollectEvents = new Collection($schedule->events())->filter(static function (Event $event): bool {
        return $event->command !== null && str_contains($event->command, CollectCommand::SIGNATURE);
    });

    expect($scheduledCollectEvents)
        ->toHaveCount(3);
});

test('a source without a schedule is not scheduled', function (): void {
    $this->setConfiguration('compass.sources', [
        fake()->slug() => [
            'driver' => 'github',
        ],
    ]);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledCollectEvents = new Collection($schedule->events())->filter(static function (Event $event): bool {
        return $event->command !== null && str_contains($event->command, CollectCommand::SIGNATURE);
    });

    expect($scheduledCollectEvents)
        ->toBeEmpty();
});

test('a frequency is scheduled at its cron expression', function (
    ScheduleFrequency $scheduleFrequency,
    string $expression,
): void {
    $this->setConfiguration('compass.sources', [
        fake()->slug() => [
            'driver' => fake()->slug(),
            'schedule' => [
                Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class)->value => $scheduleFrequency,
            ],
        ],
    ]);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledCollectEvent = new Collection($schedule->events())->sole(static function (Event $event): bool {
        return $event->command !== null && str_contains($event->command, CollectCommand::SIGNATURE);
    });

    expect($scheduledCollectEvent->expression)
        ->toBe($expression);
})->with([
    'daily' => [ScheduleFrequency::DAILY, '0 0 * * *'],
    'every fifteen minutes' => [ScheduleFrequency::EVERY_FIFTEEN_MINUTES, '*/15 * * * *'],
    'every five minutes' => [ScheduleFrequency::EVERY_FIVE_MINUTES, '*/5 * * * *'],
    'every thirty minutes' => [ScheduleFrequency::EVERY_THIRTY_MINUTES, '*/30 * * * *'],
    'hourly' => [ScheduleFrequency::HOURLY, '0 * * * *'],
    'weekly' => [ScheduleFrequency::WEEKLY, '0 0 * * 0'],
]);

test('the endpoint checks are scheduled every minute', function (): void {
    $this->setConfiguration('compass.sources', []);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledEvent = new Collection($schedule->events())->sole(static function (Event $event): bool {
        return $event->command !== null && str_ends_with($event->command, CheckSiteEndpointsCommand::SIGNATURE);
    });

    expect($scheduledEvent->expression)
        ->toBe('* * * * *');
});

test('the membership check is scheduled at its configured frequency', function (): void {
    $this->setConfiguration('compass.authentication.membership_check.schedule', ScheduleFrequency::HOURLY);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledEvent = new Collection($schedule->events())->sole(static function (Event $event): bool {
        return $event->command !== null && str_ends_with($event->command, CheckMembershipsCommand::SIGNATURE);
    });

    expect($scheduledEvent->expression)
        ->toBe('0 * * * *');
});

test('the site inspections are scheduled at the frequency of the client', function (): void {
    $this->setConfiguration('compass.client.schedule', ScheduleFrequency::DAILY);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledEvent = new Collection($schedule->events())->sole(static function (Event $event): bool {
        return $event->command !== null && str_ends_with($event->command, InspectSitesCommand::SIGNATURE);
    });

    expect($scheduledEvent->expression)
        ->toBe('0 0 * * *');
});

test('the history prune is scheduled daily', function (): void {
    $this->setConfiguration('compass.sources', []);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledEvent = new Collection($schedule->events())->sole(static function (Event $event): bool {
        return $event->command !== null && str_ends_with($event->command, PruneHistoryCommand::SIGNATURE);
    });

    expect($scheduledEvent->expression)
        ->toBe('0 0 * * *');
});

test('a collector of a source is described by its source and collector', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => fake()->slug(),
            'schedule' => [
                CollectorType::PULL_REQUESTS->value => Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class),
            ],
        ],
    ]);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledCollectEvent = new Collection($schedule->events())->sole(static function (Event $event): bool {
        return $event->command !== null && str_contains($event->command, CollectCommand::SIGNATURE);
    });

    expect($scheduledCollectEvent->description)
        ->toBe(sprintf('%s · Pull requests', $source));
});

test('a collector that is not a collector type is not described', function (): void {
    $this->setConfiguration('compass.sources', [
        fake()->slug() => [
            'driver' => fake()->slug(),
            'schedule' => [
                fake()->slug() => Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class),
            ],
        ],
    ]);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledCollectEvent = new Collection($schedule->events())->sole(static function (Event $event): bool {
        return $event->command !== null && str_contains($event->command, CollectCommand::SIGNATURE);
    });

    expect($scheduledCollectEvent->description)
        ->toBeNull();
});

test('a task is described by its task', function (string $signature, string $label): void {
    $this->setConfiguration('compass.sources', []);
    $schedule = $this->application()->make(Schedule::class);

    $scheduledEvent = new Collection($schedule->events())->sole(static function (Event $event) use ($signature): bool {
        return $event->command !== null && str_ends_with($event->command, $signature);
    });

    expect($scheduledEvent->description)
        ->toBe($label);
})->with([
    'endpoint checks' => [CheckSiteEndpointsCommand::SIGNATURE, 'Site endpoints'],
    'history prune' => [PruneHistoryCommand::SIGNATURE, 'History cleanup'],
    'membership check' => [CheckMembershipsCommand::SIGNATURE, 'Memberships'],
    'site inspections' => [InspectSitesCommand::SIGNATURE, 'Site reports'],
]);
