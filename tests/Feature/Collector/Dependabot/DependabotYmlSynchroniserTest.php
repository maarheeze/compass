<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Collector\Dependabot\DependabotYmlSynchroniser;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;

test('store stores the dependabot yml of the repository', function (): void {
    $repository = Repository::factory()->create();
    $version = fake()->sha1();
    $dependabotUpdateEntries = new DependabotUpdateEntryCollection([
        new DependabotUpdateEntry([
            'package-ecosystem' => fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']),
            'directory' => '/',
        ]),
    ]);

    $dependabotYmlSynchroniser = $this->application()->make(DependabotYmlSynchroniser::class);
    $dependabotYmlSynchroniser->store($repository, $version, $dependabotUpdateEntries);

    $this->assertDatabaseHas(DependabotYml::class, [
        'repository_id' => $repository->id,
        'version' => $version,
        'update_entries' => $dependabotUpdateEntries->toJson(),
        'is_readable' => true,
    ]);
});

test('store marks an unreadable dependabot yml of the repository readable', function (): void {
    $dependabotYml = DependabotYml::factory()->create([
        'update_entries' => new DependabotUpdateEntryCollection(),
        'is_readable' => false,
    ]);

    $dependabotYmlSynchroniser = $this->application()->make(DependabotYmlSynchroniser::class);
    $dependabotYmlSynchroniser->store($dependabotYml->repository, fake()->sha1(), new DependabotUpdateEntryCollection());

    $this->assertDatabaseHas(DependabotYml::class, [
        'id' => $dependabotYml->id,
        'is_readable' => true,
    ]);
});

test('store unreadable stores the dependabot yml of the repository without update entries', function (): void {
    $repository = Repository::factory()->create();
    $version = fake()->sha1();

    $dependabotYmlSynchroniser = $this->application()->make(DependabotYmlSynchroniser::class);
    $dependabotYmlSynchroniser->storeUnreadable($repository, $version);

    $this->assertDatabaseHas(DependabotYml::class, [
        'repository_id' => $repository->id,
        'version' => $version,
        'update_entries' => '[]',
        'is_readable' => false,
    ]);
});

test('store unreadable replaces the dependabot yml the repository already has', function (): void {
    $dependabotYml = DependabotYml::factory()->create();
    $version = fake()->unique()->sha1();

    $dependabotYmlSynchroniser = $this->application()->make(DependabotYmlSynchroniser::class);
    $dependabotYmlSynchroniser->storeUnreadable($dependabotYml->repository, $version);

    $this->assertDatabaseHas(DependabotYml::class, [
        'id' => $dependabotYml->id,
        'version' => $version,
        'update_entries' => '[]',
        'is_readable' => false,
    ]);
});

test('store replaces the dependabot yml the repository already has', function (): void {
    $dependabotYml = DependabotYml::factory()->create();
    $version = fake()->unique()->sha1();

    $dependabotYmlSynchroniser = $this->application()->make(DependabotYmlSynchroniser::class);
    $dependabotYmlSynchroniser->store($dependabotYml->repository, $version, new DependabotUpdateEntryCollection());

    $this->assertDatabaseHas(DependabotYml::class, [
        'id' => $dependabotYml->id,
        'version' => $version,
    ]);
});

test('delete removes the dependabot yml of the repository', function (): void {
    $dependabotYml = DependabotYml::factory()->create();

    $dependabotYmlSynchroniser = $this->application()->make(DependabotYmlSynchroniser::class);
    $dependabotYmlSynchroniser->delete($dependabotYml->repository);

    $this->assertDatabaseMissing(DependabotYml::class, ['id' => $dependabotYml->id]);
});
