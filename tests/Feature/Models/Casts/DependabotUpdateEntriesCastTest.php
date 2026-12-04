<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Models\Casts\DependabotUpdateEntriesCast;
use Maarheeze\Compass\Models\DependabotYml;

test('get turns the stored json into the update entries', function (): void {
    $settings = [
        'package-ecosystem' => fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']),
        'directory' => '/',
        'schedule' => ['interval' => 'weekly'],
    ];

    $dependabotUpdateEntriesCast = new DependabotUpdateEntriesCast();
    $dependabotUpdateEntries = $dependabotUpdateEntriesCast->get(
        new DependabotYml(),
        'update_entries',
        json_encode([$settings], JSON_THROW_ON_ERROR),
        [],
    );

    expect($dependabotUpdateEntries->map(static function (DependabotUpdateEntry $dependabotUpdateEntry): array {
        return $dependabotUpdateEntry->settings;
    })->all())
        ->toBe([$settings]);
});

test('set turns the update entries into json', function (): void {
    $settings = [
        'package-ecosystem' => fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']),
        'directory' => '/',
    ];

    $dependabotUpdateEntriesCast = new DependabotUpdateEntriesCast();
    $storedJson = $dependabotUpdateEntriesCast->set(
        new DependabotYml(),
        'update_entries',
        new DependabotUpdateEntryCollection([new DependabotUpdateEntry($settings)]),
        [],
    );

    expect($storedJson)
        ->toBe(json_encode([$settings], JSON_THROW_ON_ERROR));
});
