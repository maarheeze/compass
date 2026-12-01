<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Collector\Npm\Json\PackageJsonSummary;
use Maarheeze\Compass\Collector\Npm\Json\PackageJsonSynchroniser;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

test('store stores the package json of the repository', function (): void {
    $repository = Repository::factory()->create();
    $version = fake()->sha1();

    $packageJsonSynchroniser = $this->application()->make(PackageJsonSynchroniser::class);
    $packageJsonSynchroniser->store($repository, $version, new PackageJsonSummary(new PackageJsonPackageCollection()));

    $this->assertDatabaseHas(PackageJson::class, [
        'repository_id' => $repository->id,
        'version' => $version,
    ]);
});

test('store stores the packages', function (): void {
    $repository = Repository::factory()->create();
    $package = new PackageJsonPackage([
        'name' => fake()->slug(),
        'constraint' => fake()->numerify('^#.#.#'),
        'section' => Assert::isInstanceOf(fake()->randomElement(PackageSection::cases()), PackageSection::class),
    ]);

    $packageJsonSynchroniser = $this->application()->make(PackageJsonSynchroniser::class);
    $packageJsonSynchroniser->store($repository, fake()->sha1(), new PackageJsonSummary(new PackageJsonPackageCollection([$package])));

    $this->assertDatabaseHas(PackageJsonPackage::class, [
        'package_json_id' => PackageJson::query()->where('repository_id', $repository->id)->sole()->id,
        'name' => $package->name,
        'constraint' => $package->constraint,
        'section' => $package->section,
    ]);
});

test('store replaces the package json collected before', function (): void {
    $packageJson = PackageJson::factory()->create(['version' => fake()->unique()->sha1()]);
    $version = fake()->unique()->sha1();

    $packageJsonSynchroniser = $this->application()->make(PackageJsonSynchroniser::class);
    $packageJsonSynchroniser->store($packageJson->repository, $version, new PackageJsonSummary(new PackageJsonPackageCollection()));

    $this->assertDatabaseHas(PackageJson::class, [
        'id' => $packageJson->id,
        'version' => $version,
    ]);
});

test('store removes the packages collected before', function (): void {
    $packageJsonPackage = PackageJsonPackage::factory()->create();
    $repository = $packageJsonPackage->packageJson->repository;

    $packageJsonSynchroniser = $this->application()->make(PackageJsonSynchroniser::class);
    $packageJsonSynchroniser->store($repository, fake()->sha1(), new PackageJsonSummary(new PackageJsonPackageCollection()));

    $this->assertDatabaseMissing(PackageJsonPackage::class, ['id' => $packageJsonPackage->id]);
});

test('delete removes the package json of the repository', function (): void {
    $packageJson = PackageJson::factory()->create();

    $packageJsonSynchroniser = $this->application()->make(PackageJsonSynchroniser::class);
    $packageJsonSynchroniser->delete($packageJson->repository);

    $this->assertDatabaseMissing(PackageJson::class, ['id' => $packageJson->id]);
});
