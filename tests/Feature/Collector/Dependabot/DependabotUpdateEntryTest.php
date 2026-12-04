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

test('covers default branch is true without a target branch', function (): void {
    $dependabotUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']),
        'directory' => '/',
    ]);
    $coversDefaultBranch = $dependabotUpdateEntry->coversDefaultBranch(fake()->slug());

    expect($coversDefaultBranch)
        ->toBeTrue();
});

test('covers default branch is true when the target branch is the default branch', function (): void {
    $defaultBranch = fake()->slug();

    $dependabotUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']),
        'directory' => '/',
        'target-branch' => $defaultBranch,
    ]);
    $coversDefaultBranch = $dependabotUpdateEntry->coversDefaultBranch($defaultBranch);

    expect($coversDefaultBranch)
        ->toBeTrue();
});

test('covers default branch is false when the target branch is another branch', function (): void {
    $branches = [fake()->unique()->slug(), fake()->unique()->slug()];

    $dependabotUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']),
        'directory' => '/',
        'target-branch' => $branches[0],
    ]);
    $coversDefaultBranch = $dependabotUpdateEntry->coversDefaultBranch($branches[1]);

    expect($coversDefaultBranch)
        ->toBeFalse();
});

test('target branch is the target branch of the settings', function (): void {
    $targetBranch = fake()->slug();

    $dependabotUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']),
        'directory' => '/',
        'target-branch' => $targetBranch,
    ]);

    expect($dependabotUpdateEntry->targetBranch())
        ->toBe($targetBranch);
});

test('target branch is null without a target branch in the settings', function (): void {
    $dependabotUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']),
        'directory' => '/',
    ]);

    expect($dependabotUpdateEntry->targetBranch())
        ->toBeNull();
});
