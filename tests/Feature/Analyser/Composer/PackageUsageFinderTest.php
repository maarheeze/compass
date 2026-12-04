<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Composer\PackageUsageFinder;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\ComposerJsonPackage;
use Maarheeze\Compass\Models\ComposerLock;
use Maarheeze\Compass\Models\ComposerLockPackage;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

test('find holds the locked packages of every kind of repository', function (string $type): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => $type,
    ]);
    $lockedPackage = ComposerLockPackage::factory()->create([
        'composer_lock_id' => ComposerLock::factory()->create(['repository_id' => $repository->id])->id,
    ]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find($lockedPackage->name);

    expect($packageUsages->lockedPackages->sole()->is($lockedPackage))
        ->toBeTrue();
})->with(['project', 'library']);

test('find holds the required packages of every kind of repository', function (string $type): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    $composerJson = ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => $type,
    ]);
    $requiredPackage = ComposerJsonPackage::factory()->create(['composer_json_id' => $composerJson->id]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find($requiredPackage->name);

    expect($packageUsages->requiredPackages->sole()->is($requiredPackage))
        ->toBeTrue();
})->with(['project', 'library']);

test('find leaves out other packages', function (): void {
    $composerJson = ComposerJson::factory()->create();
    ComposerJsonPackage::factory()->create([
        'composer_json_id' => $composerJson->id,
        'name' => fake()->unique()->slug(),
    ]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find(fake()->unique()->slug());

    expect($packageUsages->requiredPackages)
        ->toBeEmpty();
});

test('find locked packages holds the locked packages of every kind of repository', function (string $type): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => $type,
    ]);
    $lockedPackage = ComposerLockPackage::factory()->create([
        'composer_lock_id' => ComposerLock::factory()->create(['repository_id' => $repository->id])->id,
    ]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $lockedPackages = $packageUsageFinder->findLockedPackages($lockedPackage->name);

    expect($lockedPackages->sole()->is($lockedPackage))
        ->toBeTrue();
})->with(['project', 'library']);

test('find locked packages orders the locked packages by the name of their repository', function (): void {
    $packageName = fake()->slug();
    $laterComposerLock = ComposerLock::factory()->create(['repository_id' => Repository::factory()->create(['name' => 'b'])->id]);
    $laterLockedPackage = ComposerLockPackage::factory()->create([
        'composer_lock_id' => $laterComposerLock->id,
        'name' => $packageName,
    ]);
    $earlierComposerLock = ComposerLock::factory()->create(['repository_id' => Repository::factory()->create(['name' => 'a'])->id]);
    $earlierLockedPackage = ComposerLockPackage::factory()->create([
        'composer_lock_id' => $earlierComposerLock->id,
        'name' => $packageName,
    ]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $lockedPackages = $packageUsageFinder->findLockedPackages($packageName);

    expect($lockedPackages->modelKeys())
        ->toEqual([$earlierLockedPackage->getKey(), $laterLockedPackage->getKey()]);
});

test('find locked packages of version holds the locked packages of the version of every kind of repository', function (string $type): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => $type,
    ]);
    $lockedPackage = ComposerLockPackage::factory()->create([
        'composer_lock_id' => ComposerLock::factory()->create(['repository_id' => $repository->id])->id,
    ]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $lockedPackagesOfVersion = $packageUsageFinder->findLockedPackagesOfVersion($lockedPackage->name, $lockedPackage->version);

    expect($lockedPackagesOfVersion->sole()->is($lockedPackage))
        ->toBeTrue();
})->with(['project', 'library']);

test('find locked packages of version leaves out other versions', function (): void {
    $lockedPackage = ComposerLockPackage::factory()->create(['version' => fake()->unique()->semver()]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $lockedPackagesOfVersion = $packageUsageFinder->findLockedPackagesOfVersion($lockedPackage->name, fake()->unique()->semver());

    expect($lockedPackagesOfVersion)
        ->toBeEmpty();
});

test('find loads of each locking repository only its own requirement of the package', function (): void {
    $composerLock = ComposerLock::factory()->create();
    $composerJson = ComposerJson::factory()->create(['repository_id' => $composerLock->repository_id]);
    $lockedPackage = ComposerLockPackage::factory()->create([
        'composer_lock_id' => $composerLock->id,
        'name' => fake()->unique()->slug(),
    ]);
    $requiredPackage = ComposerJsonPackage::factory()->create([
        'composer_json_id' => $composerJson->id,
        'name' => $lockedPackage->name,
    ]);
    ComposerJsonPackage::factory()->create([
        'composer_json_id' => $composerJson->id,
        'name' => fake()->unique()->slug(),
    ]);

    $packageUsageFinder = $this->application()->make(PackageUsageFinder::class);
    $packageUsages = $packageUsageFinder->find($lockedPackage->name);

    $loadedRequiredPackages = Assert::isInstanceOf($packageUsages->lockedPackages->sole()->composerLock->repository->composerJson, ComposerJson::class)->packages;
    expect($loadedRequiredPackages->sole()->is($requiredPackage))
        ->toBeTrue();
});
