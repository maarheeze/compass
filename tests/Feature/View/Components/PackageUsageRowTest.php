<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Composer\RepositoryKind;
use Maarheeze\Compass\Collector\DependencyType;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\Components\PackageUsageRow;
use Webmozart\Assert\Assert;

test('render renders the package usage row view', function (): void {
    $packageUsageRow = $this->application()->make(PackageUsageRow::class, [
        'repository' => Repository::factory()->create(),
        'version' => fake()->semver(),
        'section' => Assert::isInstanceOf(fake()->randomElement(PackageSection::cases()), PackageSection::class),
        'dependencyType' => fake()->randomElement([...DependencyType::cases(), null]),
    ]);

    expect($packageUsageRow->render()->name())
        ->toBe('compass::components.package-usage-row');
});

test('url is the compass page of the repository', function (): void {
    $repository = Repository::factory()->create();

    $packageUsageRow = $this->application()->make(PackageUsageRow::class, [
        'repository' => $repository,
        'version' => fake()->semver(),
        'section' => Assert::isInstanceOf(fake()->randomElement(PackageSection::cases()), PackageSection::class),
        'dependencyType' => fake()->randomElement([...DependencyType::cases(), null]),
    ]);

    expect($packageUsageRow->url)
        ->toBe(route(RouteName::REPOSITORY, $repository));
});

test('kind is the kind of the repository', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'library',
    ]);

    $packageUsageRow = $this->application()->make(PackageUsageRow::class, [
        'repository' => $repository,
        'version' => fake()->semver(),
        'section' => Assert::isInstanceOf(fake()->randomElement(PackageSection::cases()), PackageSection::class),
        'dependencyType' => fake()->randomElement([...DependencyType::cases(), null]),
    ]);

    expect($packageUsageRow->kind)
        ->toBe(RepositoryKind::LIBRARY);
});
