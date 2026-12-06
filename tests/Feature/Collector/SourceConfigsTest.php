<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SourceConfig;
use Maarheeze\Compass\Collector\SourceConfigs;

test('get is the config of the source under the key', function (): void {
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);

    $sourceConfigs = $this->application()->make(SourceConfigs::class);
    $sourceConfig = $sourceConfigs->get($source);

    expect($sourceConfig->driver())
        ->toBe($driverName);
});

test('get refuses a key no source is configured under', function (): void {
    $this->setConfiguration('compass.sources', []);

    $sourceConfigs = $this->application()->make(SourceConfigs::class);

    $sourceConfigs->get(fake()->slug());
})->throws(InvalidArgumentException::class);

test('has is true for a key a source is configured under', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => fake()->slug(),
        ],
    ]);

    $sourceConfigs = $this->application()->make(SourceConfigs::class);
    $hasSource = $sourceConfigs->has($source);

    expect($hasSource)
        ->toBeTrue();
});

test('has is false for a key no source is configured under', function (): void {
    $this->setConfiguration('compass.sources', []);

    $sourceConfigs = $this->application()->make(SourceConfigs::class);
    $hasSource = $sourceConfigs->has(fake()->slug());

    expect($hasSource)
        ->toBeFalse();
});

test('all is the config of every source, by its key', function (): void {
    $sources = [fake()->unique()->slug(), fake()->unique()->slug()];
    $this->setConfiguration('compass.sources', [
        $sources[0] => [
            'driver' => fake()->slug(),
        ],
        $sources[1] => [
            'driver' => fake()->slug(),
        ],
    ]);

    $sourceConfigs = $this->application()->make(SourceConfigs::class);
    $allSourceConfigs = $sourceConfigs->all();

    $allSources = array_map(static function (SourceConfig $sourceConfig): string {
        return $sourceConfig->key;
    }, $allSourceConfigs);
    expect($allSources)
        ->toBe($sources);
});

test('all leaves out a source of the compass client driver', function (): void {
    $source = fake()->unique()->slug();
    $this->setConfiguration('compass.sources', [
        fake()->unique()->slug() => [
            'driver' => 'compass-client',
        ],
        $source => [
            'driver' => fake()->slug(),
        ],
    ]);

    $sourceConfigs = $this->application()->make(SourceConfigs::class);
    $allSourceConfigs = $sourceConfigs->all();

    $allSources = array_map(static function (SourceConfig $sourceConfig): string {
        return $sourceConfig->key;
    }, $allSourceConfigs);
    expect($allSources)
        ->toBe([$source]);
});
