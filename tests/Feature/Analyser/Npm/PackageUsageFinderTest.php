<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Npm\PackageUsageFinder;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\PackageLock;
use Maarheeze\Compass\Models\PackageLockPackage;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

test('find holds the named packages of the repositories', function (): void {
    $namedPackage = PackageJsonPackage::factory()->create();

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find($namedPackage->name);

    expect($packageUsages->namedPackages->sole()->is($namedPackage))
        ->toBeTrue();
});

test('find orders the named packages by the name of their repository', function (): void {
    $packageName = fake()->slug();
    $laterRepository = Repository::factory()->create(['name' => 'b-repository']);
    $earlierRepository = Repository::factory()->create(['name' => 'a-repository']);
    $laterNamedPackage = PackageJsonPackage::factory()->create([
        'package_json_id' => PackageJson::factory()->create(['repository_id' => $laterRepository->id])->id,
        'name' => $packageName,
    ]);
    $earlierNamedPackage = PackageJsonPackage::factory()->create([
        'package_json_id' => PackageJson::factory()->create(['repository_id' => $earlierRepository->id])->id,
        'name' => $packageName,
    ]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find($packageName);

    expect($packageUsages->namedPackages->modelKeys())
        ->toEqual([$earlierNamedPackage->getKey(), $laterNamedPackage->getKey()]);
});

test('find leaves out other packages', function (): void {
    PackageJsonPackage::factory()->create(['name' => fake()->unique()->slug()]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find(fake()->unique()->slug());

    expect($packageUsages->namedPackages)
        ->toBeEmpty();
});

test('find holds the locked packages of the repositories', function (): void {
    $lockedPackage = PackageLockPackage::factory()->create();

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find($lockedPackage->name);

    expect($packageUsages->lockedPackages->sole()->is($lockedPackage))
        ->toBeTrue();
});

test('find orders the locked packages by the name of their repository', function (): void {
    $packageName = fake()->slug();
    $laterRepository = Repository::factory()->create(['name' => 'b-repository']);
    $earlierRepository = Repository::factory()->create(['name' => 'a-repository']);
    $laterLockedPackage = PackageLockPackage::factory()->create([
        'package_lock_id' => PackageLock::factory()->create(['repository_id' => $laterRepository->id])->id,
        'name' => $packageName,
    ]);
    $earlierLockedPackage = PackageLockPackage::factory()->create([
        'package_lock_id' => PackageLock::factory()->create(['repository_id' => $earlierRepository->id])->id,
        'name' => $packageName,
    ]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find($packageName);

    expect($packageUsages->lockedPackages->modelKeys())
        ->toEqual([$earlierLockedPackage->getKey(), $laterLockedPackage->getKey()]);
});

test('find leaves out other locked packages', function (): void {
    PackageLockPackage::factory()->create(['name' => fake()->unique()->slug()]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find(fake()->unique()->slug());

    expect($packageUsages->lockedPackages)
        ->toBeEmpty();
});

test('find locked packages of version keeps the locked packages of the version', function (): void {
    $lockedPackage = PackageLockPackage::factory()->create();

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $lockedPackagesOfVersion = $packageUsageFinder->findLockedPackagesOfVersion($lockedPackage->name, $lockedPackage->version);

    expect($lockedPackagesOfVersion->sole()->is($lockedPackage))
        ->toBeTrue();
});

test('find locked packages of version leaves out another version', function (): void {
    $lockedPackage = PackageLockPackage::factory()->create(['version' => fake()->unique()->semver()]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $lockedPackagesOfVersion = $packageUsageFinder->findLockedPackagesOfVersion($lockedPackage->name, fake()->unique()->semver());

    expect($lockedPackagesOfVersion)
        ->toBeEmpty();
});

test('find loads of each locking repository only its own requirement of the package', function (): void {
    $packageLock = PackageLock::factory()->create();
    $packageJson = PackageJson::factory()->create(['repository_id' => $packageLock->repository_id]);
    $lockedPackage = PackageLockPackage::factory()->create([
        'package_lock_id' => $packageLock->id,
        'name' => fake()->unique()->slug(),
    ]);
    $requiredPackage = PackageJsonPackage::factory()->create([
        'package_json_id' => $packageJson->id,
        'name' => $lockedPackage->name,
    ]);
    PackageJsonPackage::factory()->create([
        'package_json_id' => $packageJson->id,
        'name' => fake()->unique()->slug(),
    ]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find($lockedPackage->name);

    $loadedRequiredPackages = Assert::isInstanceOf($packageUsages->lockedPackages->sole()->packageLock->repository->packageJson, PackageJson::class)->packages;
    expect($loadedRequiredPackages->sole()->is($requiredPackage))
        ->toBeTrue();
});
