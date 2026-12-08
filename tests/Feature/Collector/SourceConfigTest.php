<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\ScheduleFrequency;
use Maarheeze\Compass\Collector\SourceConfig;
use Webmozart\Assert\Assert;

test('driver is the driver the source names', function (): void {
    $driverName = fake()->slug();
    $sourceConfig = new SourceConfig(fake()->slug(), ['driver' => $driverName]);

    $driver = $sourceConfig->driver();

    expect($driver)
        ->toBe($driverName);
});

test('has setting is true for a setting the source has', function (): void {
    $settingName = fake()->word();
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => fake()->sha1()]);

    $hasSetting = $sourceConfig->hasSetting($settingName);

    expect($hasSetting)
        ->toBeTrue();
});

test('has setting is false for a setting the source does not have', function (): void {
    $sourceConfig = new SourceConfig(fake()->slug(), []);

    $hasSetting = $sourceConfig->hasSetting(fake()->word());

    expect($hasSetting)
        ->toBeFalse();
});

test('has setting is false for a setting that is unset, as env gives it', function (): void {
    $settingName = fake()->word();
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => null]);

    $hasSetting = $sourceConfig->hasSetting($settingName);

    expect($hasSetting)
        ->toBeFalse();
});

test('setting is the setting of the source under its name', function (): void {
    $settingName = fake()->word();
    $settingValue = fake()->sha1();
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => $settingValue]);

    $setting = $sourceConfig->setting($settingName);

    expect($setting)
        ->toBe($settingValue);
});

test('setting refuses a setting the source does not have', function (): void {
    $sourceConfig = new SourceConfig(fake()->slug(), []);

    $sourceConfig->setting(fake()->word());
})->throws(InvalidArgumentException::class);

test('setting refuses a setting that is unset, empty or not a string', function (mixed $settingValue): void {
    $settingName = fake()->word();
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => $settingValue]);

    $sourceConfig->setting($settingName);
})->throws(InvalidArgumentException::class)->with([
    'unset' => [null],
    'empty' => [''],
    'not a string' => [
        function (): int {
            return fake()->randomNumber();
        },
    ],
]);

test('integer setting is the setting of the source under its name as an integer', function (): void {
    $settingName = fake()->word();
    $settingValue = fake()->randomNumber();
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => $settingValue]);

    $integerSetting = $sourceConfig->integerSetting($settingName);

    expect($integerSetting)
        ->toBe($settingValue);
});

test('integer setting reads a whole number given as a string, as env gives it', function (): void {
    $settingName = fake()->word();
    $settingValue = fake()->randomNumber();
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => sprintf('%d', $settingValue)]);

    $integerSetting = $sourceConfig->integerSetting($settingName);

    expect($integerSetting)
        ->toBe($settingValue);
});

test('integer setting refuses a setting the source does not have', function (): void {
    $sourceConfig = new SourceConfig(fake()->slug(), []);

    $sourceConfig->integerSetting(fake()->word());
})->throws(InvalidArgumentException::class);

test('integer setting refuses a setting that is unset or not a whole number', function (mixed $settingValue): void {
    $settingName = fake()->word();
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => $settingValue]);

    $sourceConfig->integerSetting($settingName);
})->throws(InvalidArgumentException::class)->with([
    'unset' => [null],
    'not a number' => [
        function (): string {
            return fake()->word();
        },
    ],
    'a fraction' => [
        function (): string {
            return sprintf('%d.5', fake()->randomNumber());
        },
    ],
]);

test('list setting is the setting of the source under its name', function (): void {
    $settingName = fake()->word();
    $settingValue = [fake()->word()];
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => $settingValue]);

    $listSetting = $sourceConfig->listSetting($settingName);

    expect($listSetting)
        ->toBe($settingValue);
});

test('list setting is empty for a setting the source does not have', function (): void {
    $sourceConfig = new SourceConfig(fake()->slug(), []);

    $listSetting = $sourceConfig->listSetting(fake()->word());

    expect($listSetting)
        ->toBeEmpty();
});

test('list setting refuses a setting that is not a list', function (mixed $settingValue): void {
    $settingName = fake()->word();
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => $settingValue]);

    $sourceConfig->listSetting($settingName);
})->throws(InvalidArgumentException::class)->with([
    'a string' => [
        function (): string {
            return fake()->word();
        },
    ],
    'a map' => [
        function (): array {
            return [fake()->unique()->word() => fake()->word()];
        },
    ],
]);

test('map setting is the setting of the source under its name', function (): void {
    $settingName = fake()->word();
    $settingValue = [fake()->unique()->word() => fake()->word()];
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => $settingValue]);

    $mapSetting = $sourceConfig->mapSetting($settingName);

    expect($mapSetting)
        ->toBe($settingValue);
});

test('map setting is empty for a setting the source does not have', function (): void {
    $sourceConfig = new SourceConfig(fake()->slug(), []);

    $mapSetting = $sourceConfig->mapSetting(fake()->word());

    expect($mapSetting)
        ->toBeEmpty();
});

test('map setting refuses a setting that is not a map', function (mixed $settingValue): void {
    $settingName = fake()->word();
    $sourceConfig = new SourceConfig(fake()->slug(), [$settingName => $settingValue]);

    $sourceConfig->mapSetting($settingName);
})->throws(InvalidArgumentException::class)->with([
    'a string' => [
        function (): string {
            return fake()->word();
        },
    ],
    'a list' => [
        function (): array {
            return [fake()->word()];
        },
    ],
]);

test('schedule is the frequency of each collector the source schedules', function (): void {
    $collector = Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class)->value;
    $scheduleFrequency = Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class);
    $sourceConfig = new SourceConfig(fake()->slug(), ['schedule' => [$collector => $scheduleFrequency]]);

    $schedule = $sourceConfig->schedule();

    expect($schedule)
        ->toBe([$collector => $scheduleFrequency]);
});

test('schedule is empty for a source without a schedule', function (): void {
    $sourceConfig = new SourceConfig(fake()->slug(), ['driver' => fake()->slug()]);

    $schedule = $sourceConfig->schedule();

    expect($schedule)
        ->toBeEmpty();
});

test('schedule refuses a frequency that is not a schedule frequency', function (): void {
    $sourceConfig = new SourceConfig(fake()->slug(), [
        'schedule' => [
            Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class)->value => fake()->word(),
        ],
    ]);

    $sourceConfig->schedule();
})->throws(InvalidArgumentException::class);
