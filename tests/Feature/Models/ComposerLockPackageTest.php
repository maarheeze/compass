<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\DependencyType;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\ComposerJsonPackage;
use Maarheeze\Compass\Models\ComposerLock;
use Maarheeze\Compass\Models\ComposerLockPackage;

test('dependency type is direct when the composer json of its repository requires the package', function (): void {
    $composerLock = ComposerLock::factory()->create();
    $composerJson = ComposerJson::factory()->create(['repository_id' => $composerLock->repository_id]);
    $composerLockPackage = ComposerLockPackage::factory()->create(['composer_lock_id' => $composerLock->id]);
    ComposerJsonPackage::factory()->create([
        'composer_json_id' => $composerJson->id,
        'name' => $composerLockPackage->name,
    ]);

    $dependencyType = $composerLockPackage->dependencyType();

    expect($dependencyType)
        ->toBe(DependencyType::DIRECT);
});

test('dependency type is transitive when the composer json of its repository does not require the package', function (): void {
    $composerLock = ComposerLock::factory()->create();
    $composerJson = ComposerJson::factory()->create(['repository_id' => $composerLock->repository_id]);
    $composerLockPackage = ComposerLockPackage::factory()->create([
        'composer_lock_id' => $composerLock->id,
        'name' => fake()->unique()->slug(),
    ]);
    ComposerJsonPackage::factory()->create([
        'composer_json_id' => $composerJson->id,
        'name' => fake()->unique()->slug(),
    ]);

    $dependencyType = $composerLockPackage->dependencyType();

    expect($dependencyType)
        ->toBe(DependencyType::TRANSITIVE);
});

test('dependency type is transitive when its repository has no composer json', function (): void {
    $composerLockPackage = ComposerLockPackage::factory()->create();

    $dependencyType = $composerLockPackage->dependencyType();

    expect($dependencyType)
        ->toBe(DependencyType::TRANSITIVE);
});
