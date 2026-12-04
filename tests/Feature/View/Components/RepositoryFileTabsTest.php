<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Collector\RepositoryFile;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\ComposerLock;
use Maarheeze\Compass\Models\ComposerLockPackage;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\Components\RepositoryFileTabs;

test('tabs link to the collected files of the repository', function (): void {
    $repository = Repository::factory()->create();
    ComposerLock::factory()->create(['repository_id' => $repository->id]);
    DependabotYml::factory()->create(['repository_id' => $repository->id]);

    $repositoryFileTabs = $this->application()->make(RepositoryFileTabs::class, [
        'repository' => $repository,
        'repositoryFile' => RepositoryFile::COMPOSER_LOCK,
    ]);

    expect($repositoryFileTabs->tabs->pluck('url')->all())
        ->toBe([
            route(RouteName::REPOSITORY_FILE, [$repository, RepositoryFile::DEPENDABOT_YML]),
            route(RouteName::REPOSITORY_FILE, [$repository, RepositoryFile::COMPOSER_LOCK]),
        ]);
});

test('tabs mark the tab of the shown file as the only active one', function (): void {
    $repository = Repository::factory()->create();
    ComposerLock::factory()->create(['repository_id' => $repository->id]);
    DependabotYml::factory()->create(['repository_id' => $repository->id]);

    $repositoryFileTabs = $this->application()->make(RepositoryFileTabs::class, [
        'repository' => $repository,
        'repositoryFile' => RepositoryFile::COMPOSER_LOCK,
    ]);

    expect($repositoryFileTabs->tabs->where('isActive', true)->sole()->label)
        ->toBe(RepositoryFile::COMPOSER_LOCK->value);
});

test('tabs count the rows of each file', function (): void {
    $repository = Repository::factory()->create();
    $dependabotUpdateEntryCount = fake()->numberBetween(1, 3);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection(array_map(
            static function (): DependabotUpdateEntry {
                return new DependabotUpdateEntry(['package-ecosystem' => fake()->randomElement(['composer', 'npm'])]);
            },
            range(1, $dependabotUpdateEntryCount),
        )),
    ]);
    $composerLock = ComposerLock::factory()->create(['repository_id' => $repository->id]);
    $lockedPackageCount = fake()->numberBetween(1, 3);
    ComposerLockPackage::factory()
        ->count($lockedPackageCount)
        ->create(['composer_lock_id' => $composerLock->id]);

    $repositoryFileTabs = $this->application()->make(RepositoryFileTabs::class, [
        'repository' => $repository,
        'repositoryFile' => RepositoryFile::DEPENDABOT_YML,
    ]);

    expect($repositoryFileTabs->tabs->pluck('count')->all())
        ->toBe([$dependabotUpdateEntryCount, $lockedPackageCount]);
});
