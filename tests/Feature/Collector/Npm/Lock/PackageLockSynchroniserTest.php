<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\PackageLockPackageCollection;
use Maarheeze\Compass\Collector\Npm\Lock\PackageLockSummary;
use Maarheeze\Compass\Collector\Npm\Lock\PackageLockSynchroniser;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Models\PackageLock;
use Maarheeze\Compass\Models\PackageLockPackage;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

test('store stores the package lock of the repository', function (): void {
    $repository = Repository::factory()->create();
    $version = fake()->sha1();

    $packageLockSynchroniser = $this->application()->make(PackageLockSynchroniser::class);
    $packageLockSynchroniser->store($repository, $version, new PackageLockSummary(new PackageLockPackageCollection()));

    $this->assertDatabaseHas(PackageLock::class, [
        'repository_id' => $repository->id,
        'version' => $version,
    ]);
});

test('store stores the locked packages', function (): void {
    $repository = Repository::factory()->create();
    $lockedPackage = new PackageLockPackage([
        'name' => fake()->slug(),
        'version' => fake()->semver(),
        'section' => Assert::isInstanceOf(fake()->randomElement(PackageSection::cases()), PackageSection::class),
    ]);

    $packageLockSynchroniser = $this->application()->make(PackageLockSynchroniser::class);
    $packageLockSynchroniser->store($repository, fake()->sha1(), new PackageLockSummary(
        new PackageLockPackageCollection([$lockedPackage]),
    ));

    $this->assertDatabaseHas(PackageLockPackage::class, [
        'package_lock_id' => PackageLock::query()->where('repository_id', $repository->id)->sole()->id,
        'name' => $lockedPackage->name,
        'version' => $lockedPackage->version,
        'section' => $lockedPackage->section,
    ]);
});

test('store replaces the package lock collected before', function (): void {
    $packageLock = PackageLock::factory()->create(['version' => fake()->unique()->sha1()]);
    $version = fake()->unique()->sha1();

    $packageLockSynchroniser = $this->application()->make(PackageLockSynchroniser::class);
    $packageLockSynchroniser->store($packageLock->repository, $version, new PackageLockSummary(
        new PackageLockPackageCollection(),
    ));

    $this->assertDatabaseHas(PackageLock::class, [
        'id' => $packageLock->id,
        'version' => $version,
    ]);
});

test('store removes the packages collected before', function (): void {
    $packageLockPackage = PackageLockPackage::factory()->create();
    $repository = $packageLockPackage->packageLock->repository;

    $packageLockSynchroniser = $this->application()->make(PackageLockSynchroniser::class);
    $packageLockSynchroniser->store($repository, fake()->sha1(), new PackageLockSummary(
        new PackageLockPackageCollection(),
    ));

    $this->assertDatabaseMissing(PackageLockPackage::class, ['id' => $packageLockPackage->id]);
});

test('delete removes the package lock of the repository', function (): void {
    $packageLock = PackageLock::factory()->create();

    $packageLockSynchroniser = $this->application()->make(PackageLockSynchroniser::class);
    $packageLockSynchroniser->delete($packageLock->repository);

    $this->assertDatabaseMissing(PackageLock::class, ['id' => $packageLock->id]);
});
