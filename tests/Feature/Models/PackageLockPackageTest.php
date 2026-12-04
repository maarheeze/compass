<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\DependencyType;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\PackageLock;
use Maarheeze\Compass\Models\PackageLockPackage;

test('dependency type is direct when the package json of its repository requires the package', function (): void {
    $packageLock = PackageLock::factory()->create();
    $packageJson = PackageJson::factory()->create(['repository_id' => $packageLock->repository_id]);
    $packageLockPackage = PackageLockPackage::factory()->create(['package_lock_id' => $packageLock->id]);
    PackageJsonPackage::factory()->create([
        'package_json_id' => $packageJson->id,
        'name' => $packageLockPackage->name,
    ]);

    $dependencyType = $packageLockPackage->dependencyType();

    expect($dependencyType)
        ->toBe(DependencyType::DIRECT);
});

test('dependency type is transitive when the package json of its repository does not require the package', function (): void {
    $packageLock = PackageLock::factory()->create();
    $packageJson = PackageJson::factory()->create(['repository_id' => $packageLock->repository_id]);
    $packageLockPackage = PackageLockPackage::factory()->create([
        'package_lock_id' => $packageLock->id,
        'name' => fake()->unique()->slug(),
    ]);
    PackageJsonPackage::factory()->create([
        'package_json_id' => $packageJson->id,
        'name' => fake()->unique()->slug(),
    ]);

    $dependencyType = $packageLockPackage->dependencyType();

    expect($dependencyType)
        ->toBe(DependencyType::TRANSITIVE);
});

test('dependency type is transitive when its repository has no package json', function (): void {
    $packageLockPackage = PackageLockPackage::factory()->create();

    $dependencyType = $packageLockPackage->dependencyType();

    expect($dependencyType)
        ->toBe(DependencyType::TRANSITIVE);
});
