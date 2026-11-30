<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\ComposerJsonPackageCollection;
use Maarheeze\Compass\Collector\Composer\Json\ComposerJsonReader;
use Maarheeze\Compass\Collector\Composer\PackageSection;
use Maarheeze\Compass\Models\ComposerJsonPackage;

test('type is the type in the composer json', function (): void {
    $type = fake()->word();

    $composerJsonReader = $this->application()->make(ComposerJsonReader::class);
    $composerJsonSummary = $composerJsonReader->read(json_encode(['type' => $type], JSON_THROW_ON_ERROR));

    expect($composerJsonSummary->type)
        ->toBe($type);
});

test('type is null when the composer json has none', function (): void {
    $composerJsonReader = $this->application()->make(ComposerJsonReader::class);
    $composerJsonSummary = $composerJsonReader->read(json_encode([
        'name' => fake()->slug(),
    ], JSON_THROW_ON_ERROR));

    expect($composerJsonSummary->type)
        ->toBeNull();
});

test('php constraint is the required php version', function (): void {
    $phpConstraint = fake()->numerify('^#.#');

    $composerJsonReader = $this->application()->make(ComposerJsonReader::class);
    $composerJsonSummary = $composerJsonReader->read(json_encode([
        'require' => [
            'php' => $phpConstraint,
        ],
    ], JSON_THROW_ON_ERROR));

    expect($composerJsonSummary->phpConstraint)
        ->toBe($phpConstraint);
});

test('php constraint is null when php is not required', function (): void {
    $composerJsonReader = $this->application()->make(ComposerJsonReader::class);
    $composerJsonSummary = $composerJsonReader->read(json_encode([
        'name' => fake()->slug(),
    ], JSON_THROW_ON_ERROR));

    expect($composerJsonSummary->phpConstraint)
        ->toBeNull();
});

test('minimum stability is the minimum stability in the composer json', function (): void {
    $minimumStability = fake()->word();

    $composerJsonReader = $this->application()->make(ComposerJsonReader::class);
    $composerJsonSummary = $composerJsonReader->read(json_encode([
        'minimum-stability' => $minimumStability,
    ], JSON_THROW_ON_ERROR));

    expect($composerJsonSummary->minimumStability)
        ->toBe($minimumStability);
});

test('minimum stability is null when the composer json has none', function (): void {
    $composerJsonReader = $this->application()->make(ComposerJsonReader::class);
    $composerJsonSummary = $composerJsonReader->read(json_encode([
        'name' => fake()->slug(),
    ], JSON_THROW_ON_ERROR));

    expect($composerJsonSummary->minimumStability)
        ->toBeNull();
});

test('prefer stable is the prefer stable in the composer json', function (): void {
    $preferStable = fake()->boolean();

    $composerJsonReader = $this->application()->make(ComposerJsonReader::class);
    $composerJsonSummary = $composerJsonReader->read(json_encode([
        'prefer-stable' => $preferStable,
    ], JSON_THROW_ON_ERROR));

    expect($composerJsonSummary->preferStable)
        ->toBe($preferStable);
});

test('prefer stable is false when the composer json has none', function (): void {
    $composerJsonReader = $this->application()->make(ComposerJsonReader::class);
    $composerJsonSummary = $composerJsonReader->read(json_encode([
        'name' => fake()->slug(),
    ], JSON_THROW_ON_ERROR));

    expect($composerJsonSummary->preferStable)
        ->toBeFalse();
});

test('required packages are the packages of require and require dev with their section', function (): void {
    $productionPackage = new ComposerJsonPackage([
        'name' => sprintf('%s/%s', fake()->slug(), fake()->slug()),
        'constraint' => fake()->numerify('^#.#'),
        'section' => PackageSection::PRODUCTION,
    ]);
    $developmentPackage = new ComposerJsonPackage([
        'name' => sprintf('%s/%s', fake()->slug(), fake()->slug()),
        'constraint' => fake()->numerify('^#.#'),
        'section' => PackageSection::DEVELOPMENT,
    ]);

    $composerJsonReader = $this->application()->make(ComposerJsonReader::class);
    $composerJsonSummary = $composerJsonReader->read(json_encode([
        'require' => [
            $productionPackage->name => $productionPackage->constraint,
        ],
        'require-dev' => [
            $developmentPackage->name => $developmentPackage->constraint,
        ],
    ], JSON_THROW_ON_ERROR));

    expect($composerJsonSummary->requiredPackages)
        ->toEqual(new ComposerJsonPackageCollection([$productionPackage, $developmentPackage]));
});

test('required packages leave out platform requirements', function (): void {
    $composerJsonReader = $this->application()->make(ComposerJsonReader::class);
    $composerJsonSummary = $composerJsonReader->read(json_encode([
        'require' => [
            'php' => fake()->numerify('^#.#'),
            sprintf('ext-%s', fake()->word()) => '*',
        ],
    ], JSON_THROW_ON_ERROR));

    expect($composerJsonSummary->requiredPackages)
        ->toBeEmpty();
});
