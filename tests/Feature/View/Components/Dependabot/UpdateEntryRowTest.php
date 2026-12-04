<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\Components\Dependabot\UpdateEntryRow;

test('broken rule messages are the messages of the rules the entry breaks', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $this->setConfiguration('compass.dependabot', [
        'npm' => ['allow.*.dependency-type' => 'not_in:all'],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    $dependabotUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => 'npm',
        'directory' => '/',
        'allow' => [['dependency-type' => 'all']],
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([$dependabotUpdateEntry]),
    ]);

    $updateEntryRow = $this->application()->make(UpdateEntryRow::class, [
        'repository' => $repository,
        'dependabotUpdateEntry' => $dependabotUpdateEntry,
    ]);

    expect($updateEntryRow->brokenRuleMessages)
        ->toHaveCount(1);
});

test('render renders the update entry row view', function (): void {
    $repository = Repository::factory()->create();
    $dependabotUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']),
        'directory' => '/',
    ]);

    $updateEntryRow = $this->application()->make(UpdateEntryRow::class, [
        'repository' => $repository,
        'dependabotUpdateEntry' => $dependabotUpdateEntry,
    ]);

    expect($updateEntryRow->render()->name())
        ->toBe('compass::components.dependabot.update-entry-row');
});
