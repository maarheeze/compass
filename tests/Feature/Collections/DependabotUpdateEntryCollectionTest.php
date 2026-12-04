<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;

test('package ecosystems are the package ecosystems of the updates', function (): void {
    $packageEcosystems = fake()->randomElements(['composer', 'docker', 'github-actions', 'npm'], 2);

    $dependabotUpdateEntryCollection = new DependabotUpdateEntryCollection([
        new DependabotUpdateEntry([
            'package-ecosystem' => $packageEcosystems[0],
            'directory' => '/',
        ]),
        new DependabotUpdateEntry([
            'package-ecosystem' => $packageEcosystems[1],
            'directory' => '/',
        ]),
    ]);

    expect($dependabotUpdateEntryCollection->packageEcosystems()->all())
        ->toBe($packageEcosystems);
});

test('package ecosystems hold a package ecosystem updated in several directories once', function (): void {
    $packageEcosystem = fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']);

    $dependabotUpdateEntryCollection = new DependabotUpdateEntryCollection([
        new DependabotUpdateEntry([
            'package-ecosystem' => $packageEcosystem,
            'directory' => '/',
        ]),
        new DependabotUpdateEntry([
            'package-ecosystem' => $packageEcosystem,
            'directory' => sprintf('/%s', fake()->slug()),
        ]),
    ]);

    expect($dependabotUpdateEntryCollection->packageEcosystems()->all())
        ->toBe([$packageEcosystem]);
});

test('update entries covering default branch leave out the entries for another branch', function (): void {
    $branches = [fake()->unique()->slug(), fake()->unique()->slug()];
    $defaultBranchUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => 'npm',
        'directory' => '/',
    ]);

    $dependabotUpdateEntryCollection = new DependabotUpdateEntryCollection([
        new DependabotUpdateEntry([
            'package-ecosystem' => 'npm',
            'directory' => '/',
            'target-branch' => $branches[0],
        ]),
        $defaultBranchUpdateEntry,
    ]);
    $updateEntriesCoveringDefaultBranch = $dependabotUpdateEntryCollection->updateEntriesCoveringDefaultBranch(
        $branches[1],
    );

    expect($updateEntriesCoveringDefaultBranch->all())
        ->toBe([$defaultBranchUpdateEntry]);
});

test('update entries of package ecosystem leave out the entries of another package ecosystem', function (): void {
    $npmUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => 'npm',
        'directory' => '/',
    ]);

    $dependabotUpdateEntryCollection = new DependabotUpdateEntryCollection([
        new DependabotUpdateEntry([
            'package-ecosystem' => 'composer',
            'directory' => '/',
        ]),
        $npmUpdateEntry,
    ]);
    $updateEntriesOfPackageEcosystem = $dependabotUpdateEntryCollection->updateEntriesOfPackageEcosystem('npm');

    expect($updateEntriesOfPackageEcosystem->all())
        ->toBe([$npmUpdateEntry]);
});
