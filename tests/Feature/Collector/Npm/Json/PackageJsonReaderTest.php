<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Collector\Npm\Json\PackageJsonReader;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Models\PackageJsonPackage;

test('packages are the packages of dependencies and dev dependencies with their section', function (): void {
    $productionPackage = new PackageJsonPackage([
        'name' => fake()->unique()->slug(),
        'constraint' => fake()->numerify('^#.#.#'),
        'section' => PackageSection::PRODUCTION,
    ]);
    $developmentPackage = new PackageJsonPackage([
        'name' => fake()->unique()->slug(),
        'constraint' => fake()->numerify('^#.#.#'),
        'section' => PackageSection::DEVELOPMENT,
    ]);

    $packageJsonReader = $this->application()->make(PackageJsonReader::class);
    $packageJsonSummary = $packageJsonReader->read(json_encode([
        'dependencies' => [
            $productionPackage->name => $productionPackage->constraint,
        ],
        'devDependencies' => [
            $developmentPackage->name => $developmentPackage->constraint,
        ],
    ], JSON_THROW_ON_ERROR));

    expect($packageJsonSummary->packages)
        ->toEqual(new PackageJsonPackageCollection([$productionPackage, $developmentPackage]));
});

test('packages are empty when the package json names no dependencies', function (): void {
    $packageJsonReader = $this->application()->make(PackageJsonReader::class);
    $packageJsonSummary = $packageJsonReader->read(json_encode([
        'name' => fake()->slug(),
    ], JSON_THROW_ON_ERROR));

    expect($packageJsonSummary->packages)
        ->toBeEmpty();
});
