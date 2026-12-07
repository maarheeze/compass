<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\ConfiguredServerMonitorCollection;
use Maarheeze\Compass\Collector\ServerMonitors\ConfiguredServerMonitor;
use Maarheeze\Compass\Collector\ServerMonitors\ConfiguredServerMonitors;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Collector\SourceConfig;
use Webmozart\Assert\Assert;

test('configured server monitors are the monitors the source requires', function (): void {
    $type = Assert::isInstanceOf(fake()->randomElement(ServerMonitorType::cases()), ServerMonitorType::class);
    $operator = Assert::isInstanceOf(fake()->randomElement(ServerMonitorOperator::cases()), ServerMonitorOperator::class);
    $threshold = fake()->numberBetween(1, 100);
    $configuredServerMonitors = new ConfiguredServerMonitors(new SourceConfig(fake()->slug(), [
        'monitors' => [
            [
                'type' => $type,
                'operator' => $operator,
                'threshold' => $threshold,
            ],
        ],
    ]));

    $configuredServerMonitorCollection = $configuredServerMonitors->configuredServerMonitors();

    expect($configuredServerMonitorCollection)
        ->toEqual(new ConfiguredServerMonitorCollection([new ConfiguredServerMonitor($type, $operator, $threshold)]));
});

test('configured server monitors are empty for a source without monitors', function (): void {
    $configuredServerMonitors = new ConfiguredServerMonitors(new SourceConfig(fake()->slug(), []));

    $configuredServerMonitorCollection = $configuredServerMonitors->configuredServerMonitors();

    expect($configuredServerMonitorCollection)
        ->toBeEmpty();
});

test('configured server monitors refuse a monitor that is not a monitor type, operator and threshold', function (array $monitorSetting): void {
    new ConfiguredServerMonitors(new SourceConfig(fake()->slug(), [
        'monitors' => [$monitorSetting],
    ]));
})->throws(InvalidArgumentException::class)->with([
    'a type that is not a monitor type' => [
        function (): array {
            return [
                'type' => fake()->word(),
                'operator' => ServerMonitorOperator::GTE,
                'threshold' => fake()->numberBetween(1, 100),
            ];
        },
    ],
    'an operator that is not a monitor operator' => [
        function (): array {
            return [
                'type' => ServerMonitorType::DISK,
                'operator' => fake()->word(),
                'threshold' => fake()->numberBetween(1, 100),
            ];
        },
    ],
    'a threshold that is not a number' => [
        function (): array {
            return [
                'type' => ServerMonitorType::DISK,
                'operator' => ServerMonitorOperator::GTE,
                'threshold' => fake()->word(),
            ];
        },
    ],
    'no threshold' => [
        function (): array {
            return [
                'type' => ServerMonitorType::DISK,
                'operator' => ServerMonitorOperator::GTE,
            ];
        },
    ],
]);
