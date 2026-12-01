<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Npm\PackageUsageFinder;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\Repository;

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
