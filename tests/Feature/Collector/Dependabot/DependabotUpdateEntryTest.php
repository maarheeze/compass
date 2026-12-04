<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Webmozart\Assert\InvalidArgumentException;

test('package ecosystem is the package ecosystem of the settings', function (): void {
    $packageEcosystem = fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']);

    $dependabotUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => $packageEcosystem,
        'directory' => '/',
    ]);

    expect($dependabotUpdateEntry->packageEcosystem())
        ->toBe($packageEcosystem);
});

test('json serialize is the settings', function (): void {
    $settings = [
        'package-ecosystem' => fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']),
        'directory' => '/',
    ];

    $dependabotUpdateEntry = new DependabotUpdateEntry($settings);

    expect($dependabotUpdateEntry->jsonSerialize())
        ->toBe($settings);
});

test('construction refuses settings without a package ecosystem', function (): void {
    new DependabotUpdateEntry(['directory' => '/']);
})->throws(InvalidArgumentException::class);
