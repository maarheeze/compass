<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\RepositoryFile;
use Maarheeze\Compass\Collector\RepositoryFiles;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\ComposerLock;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\PackageLock;
use Maarheeze\Compass\Models\Repository;

test('collected files are the files of the repository with dependabot yml first, then composer, then npm', function (): void {
    $repository = Repository::factory()->create();
    PackageLock::factory()->create(['repository_id' => $repository->id]);
    PackageJson::factory()->create(['repository_id' => $repository->id]);
    ComposerLock::factory()->create(['repository_id' => $repository->id]);
    ComposerJson::factory()->create(['repository_id' => $repository->id]);
    DependabotYml::factory()->create(['repository_id' => $repository->id]);

    $repositoryFiles = $this->application()->make(RepositoryFiles::class);
    $collectedFiles = $repositoryFiles->collectedFiles($repository);

    expect($collectedFiles->all())
        ->toBe([
            RepositoryFile::DEPENDABOT_YML,
            RepositoryFile::COMPOSER_JSON,
            RepositoryFile::COMPOSER_LOCK,
            RepositoryFile::PACKAGE_JSON,
            RepositoryFile::PACKAGE_LOCK,
        ]);
});

test('collected files leave out the files the repository does not have', function (): void {
    $repository = Repository::factory()->create();
    ComposerLock::factory()->create(['repository_id' => $repository->id]);

    $repositoryFiles = $this->application()->make(RepositoryFiles::class);
    $collectedFiles = $repositoryFiles->collectedFiles($repository);

    expect($collectedFiles->all())
        ->toBe([RepositoryFile::COMPOSER_LOCK]);
});
