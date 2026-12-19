<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Analyser\Composer\RepositoryKind;
use Maarheeze\Compass\Collector\Repositories\RepositoryVisibility;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\RepositoryFilter;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\ComposerLock;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\PackageLock;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\FilterOption;
use Maarheeze\Uuid\Uuid;

test('collected keeps a collected repository', function (): void {
    $collectedRepository = Repository::factory()->create(['missing_at' => null]);

    $collectedRepositories = Repository::query()
        ->collected()
        ->get();

    expect($collectedRepositories->sole()->is($collectedRepository))
        ->toBeTrue();
});

test('collected leaves out a missing repository', function (): void {
    Repository::factory()->create(['missing_at' => fake()->dateTime()]);

    $collectedRepositories = Repository::query()
        ->collected()
        ->get();

    expect($collectedRepositories)
        ->toBeEmpty();
});

test('missing keeps a missing repository that is not ignored', function (): void {
    $missingRepository = Repository::factory()->create([
        'missing_at' => fake()->dateTime(),
        'missing_ignored_at' => null,
    ]);

    $missingRepositories = Repository::query()
        ->missing()
        ->get();

    expect($missingRepositories->sole()->is($missingRepository))
        ->toBeTrue();
});

test('missing leaves out an ignored repository', function (): void {
    Repository::factory()->create([
        'missing_at' => fake()->dateTime(),
        'missing_ignored_at' => fake()->dateTime(),
    ]);

    $missingRepositories = Repository::query()
        ->missing()
        ->get();

    expect($missingRepositories)
        ->toBeEmpty();
});

test('missing leaves out a collected repository', function (): void {
    Repository::factory()->create(['missing_at' => null]);

    $missingRepositories = Repository::query()
        ->missing()
        ->get();

    expect($missingRepositories)
        ->toBeEmpty();
});

test('not collected keeps a missing repository', function (): void {
    $notCollectedRepository = Repository::factory()->create([
        'missing_at' => fake()->dateTime(),
        'missing_ignored_at' => null,
    ]);

    $notCollectedRepositories = Repository::query()
        ->notCollected()
        ->get();

    expect($notCollectedRepositories->sole()->is($notCollectedRepository))
        ->toBeTrue();
});

test('not collected keeps an ignored repository', function (): void {
    $notCollectedRepository = Repository::factory()->create([
        'missing_at' => fake()->dateTime(),
        'missing_ignored_at' => fake()->dateTime(),
    ]);

    $notCollectedRepositories = Repository::query()
        ->notCollected()
        ->get();

    expect($notCollectedRepositories->sole()->is($notCollectedRepository))
        ->toBeTrue();
});

test('not collected leaves out a collected repository', function (): void {
    Repository::factory()->create(['missing_at' => null]);

    $notCollectedRepositories = Repository::query()
        ->notCollected()
        ->get();

    expect($notCollectedRepositories)
        ->toBeEmpty();
});

test('returned by run keeps a repository returned by the run', function (): void {
    $repository = Repository::factory()->create();

    $repositoriesReturnedByRun = Repository::query()
        ->returnedByRun($repository->run_id)
        ->get();

    expect($repositoriesReturnedByRun->sole()->is($repository))
        ->toBeTrue();
});

test('returned by run leaves out a repository returned by another run', function (): void {
    Repository::factory()->create();

    $repositoriesReturnedByRun = Repository::query()
        ->returnedByRun(Uuid::generate())
        ->get();

    expect($repositoriesReturnedByRun)
        ->toBeEmpty();
});

test('not returned by run keeps a repository returned by another run', function (): void {
    $repository = Repository::factory()->create();

    $repositoriesNotReturnedByRun = Repository::query()
        ->notReturnedByRun(Uuid::generate())
        ->get();

    expect($repositoriesNotReturnedByRun->sole()->is($repository))
        ->toBeTrue();
});

test('not returned by run leaves out a repository returned by the run', function (): void {
    $repository = Repository::factory()->create();

    $repositoriesNotReturnedByRun = Repository::query()
        ->notReturnedByRun($repository->run_id)
        ->get();

    expect($repositoriesNotReturnedByRun)
        ->toBeEmpty();
});

test('composer json out of date keeps a repository whose composer.json changed', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->unique()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'version' => fake()->unique()->sha1(),
    ]);

    $repositoriesWithComposerJsonOutOfDate = Repository::query()
        ->composerJsonOutOfDate()
        ->get();

    expect($repositoriesWithComposerJsonOutOfDate->sole()->is($repository))
        ->toBeTrue();
});

test('composer json out of date keeps a repository whose composer.json was removed', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => null]);
    ComposerJson::factory()->create(['repository_id' => $repository->id]);

    $repositoriesWithComposerJsonOutOfDate = Repository::query()
        ->composerJsonOutOfDate()
        ->get();

    expect($repositoriesWithComposerJsonOutOfDate->sole()->is($repository))
        ->toBeTrue();
});

test('composer json out of date leaves out a repository whose composer.json is unchanged', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'version' => $repository->composer_json_version,
    ]);

    $repositoriesWithComposerJsonOutOfDate = Repository::query()
        ->composerJsonOutOfDate()
        ->get();

    expect($repositoriesWithComposerJsonOutOfDate)
        ->toBeEmpty();
});

test('composer json out of date leaves out a repository that never had a composer.json', function (): void {
    Repository::factory()->create(['composer_json_version' => null]);

    $repositoriesWithComposerJsonOutOfDate = Repository::query()
        ->composerJsonOutOfDate()
        ->get();

    expect($repositoriesWithComposerJsonOutOfDate)
        ->toBeEmpty();
});

test('composer lock out of date keeps a repository whose composer.lock changed', function (): void {
    $repository = Repository::factory()->create(['composer_lock_version' => fake()->unique()->sha1()]);
    ComposerLock::factory()->create([
        'repository_id' => $repository->id,
        'version' => fake()->unique()->sha1(),
    ]);

    $repositoriesWithComposerLockOutOfDate = Repository::query()
        ->composerLockOutOfDate()
        ->get();

    expect($repositoriesWithComposerLockOutOfDate->sole()->is($repository))
        ->toBeTrue();
});

test('composer lock out of date keeps a repository whose composer.lock was removed', function (): void {
    $repository = Repository::factory()->create(['composer_lock_version' => null]);
    ComposerLock::factory()->create(['repository_id' => $repository->id]);

    $repositoriesWithComposerLockOutOfDate = Repository::query()
        ->composerLockOutOfDate()
        ->get();

    expect($repositoriesWithComposerLockOutOfDate->sole()->is($repository))
        ->toBeTrue();
});

test('composer lock out of date leaves out a repository whose composer.lock is unchanged', function (): void {
    $repository = Repository::factory()->create(['composer_lock_version' => fake()->sha1()]);
    ComposerLock::factory()->create([
        'repository_id' => $repository->id,
        'version' => $repository->composer_lock_version,
    ]);

    $repositoriesWithComposerLockOutOfDate = Repository::query()
        ->composerLockOutOfDate()
        ->get();

    expect($repositoriesWithComposerLockOutOfDate)
        ->toBeEmpty();
});

test('composer lock out of date leaves out a repository that never had a composer.lock', function (): void {
    Repository::factory()->create(['composer_lock_version' => null]);

    $repositoriesWithComposerLockOutOfDate = Repository::query()
        ->composerLockOutOfDate()
        ->get();

    expect($repositoriesWithComposerLockOutOfDate)
        ->toBeEmpty();
});

test('dependabot yml out of date keeps a repository whose dependabot.yml changed', function (): void {
    $repository = Repository::factory()->create(['dependabot_yml_version' => fake()->unique()->sha1()]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'version' => fake()->unique()->sha1(),
    ]);

    $repositoriesWithDependabotYmlOutOfDate = Repository::query()
        ->dependabotYmlOutOfDate()
        ->get();

    expect($repositoriesWithDependabotYmlOutOfDate->sole()->is($repository))
        ->toBeTrue();
});

test('dependabot yml out of date keeps a repository whose dependabot.yml was removed', function (): void {
    $repository = Repository::factory()->create(['dependabot_yml_version' => null]);
    DependabotYml::factory()->create(['repository_id' => $repository->id]);

    $repositoriesWithDependabotYmlOutOfDate = Repository::query()
        ->dependabotYmlOutOfDate()
        ->get();

    expect($repositoriesWithDependabotYmlOutOfDate->sole()->is($repository))
        ->toBeTrue();
});

test('dependabot yml out of date leaves out a repository whose dependabot.yml is unchanged', function (): void {
    $repository = Repository::factory()->create(['dependabot_yml_version' => fake()->sha1()]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'version' => $repository->dependabot_yml_version,
    ]);

    $repositoriesWithDependabotYmlOutOfDate = Repository::query()
        ->dependabotYmlOutOfDate()
        ->get();

    expect($repositoriesWithDependabotYmlOutOfDate)
        ->toBeEmpty();
});

test('dependabot yml out of date leaves out a repository that never had a dependabot.yml', function (): void {
    Repository::factory()->create(['dependabot_yml_version' => null]);

    $repositoriesWithDependabotYmlOutOfDate = Repository::query()
        ->dependabotYmlOutOfDate()
        ->get();

    expect($repositoriesWithDependabotYmlOutOfDate)
        ->toBeEmpty();
});

test('of external ids keeps a repository with one of the ids', function (): void {
    $repository = Repository::factory()->create();

    $repositoriesOfExternalIds = Repository::query()
        ->ofExternalIds(new Collection([$repository->external_id]))
        ->get();

    expect($repositoriesOfExternalIds->sole()->is($repository))
        ->toBeTrue();
});

test('of external ids leaves out a repository with another id', function (): void {
    Repository::factory()->create();

    $repositoriesOfExternalIds = Repository::query()
        ->ofExternalIds(new Collection([fake()->unique()->sha1()]))
        ->get();

    expect($repositoriesOfExternalIds)
        ->toBeEmpty();
});

test('of full names keeps a repository with one of the full names', function (): void {
    $repository = Repository::factory()->create();

    $repositoriesOfFullNames = Repository::query()
        ->ofFullNames(new Collection([$repository->full_name]))
        ->get();

    expect($repositoriesOfFullNames->sole()->is($repository))
        ->toBeTrue();
});

test('of full names leaves out a repository with another full name', function (): void {
    Repository::factory()->create();

    $repositoriesOfFullNames = Repository::query()
        ->ofFullNames(new Collection([Repository::factory()->make()->full_name]))
        ->get();

    expect($repositoriesOfFullNames)
        ->toBeEmpty();
});

test('of source keeps a repository of the source', function (): void {
    $repositoryOfSource = Repository::factory()->create();

    $repositoriesOfSource = Repository::query()
        ->ofSource($repositoryOfSource->source)
        ->get();

    expect($repositoriesOfSource->sole()->is($repositoryOfSource))
        ->toBeTrue();
});

test('of source leaves out a repository of another source', function (): void {
    Repository::factory()->create(['source' => fake()->unique()->slug()]);

    $repositoriesOfSource = Repository::query()
        ->ofSource(fake()->unique()->slug())
        ->get();

    expect($repositoriesOfSource)
        ->toBeEmpty();
});

test('listed is the repositories in the order of their name', function (): void {
    $bravoRepository = Repository::factory()->create(['name' => 'bravo']);
    $alphaRepository = Repository::factory()->create(['name' => 'alpha']);

    $listedRepositories = Repository::query()->listed();

    expect($listedRepositories->modelKeys())
        ->toEqual([$alphaRepository->getKey(), $bravoRepository->getKey()]);
});

test('listed page is the repositories in the order of their name', function (): void {
    $bravoRepository = Repository::factory()->create(['name' => 'bravo']);
    $alphaRepository = Repository::factory()->create(['name' => 'alpha']);

    $listedRepositoriesPage = Repository::query()->listedPage(new ItemsPerPage(fake()->numberBetween(2, 100)));

    expect($listedRepositoriesPage->getCollection()->modelKeys())
        ->toEqual([$alphaRepository->getKey(), $bravoRepository->getKey()]);
});

test('listed page has the given number of repositories per page', function (): void {
    $itemsPerPage = fake()->numberBetween(1, 100);

    $listedRepositoriesPage = Repository::query()->listedPage(new ItemsPerPage($itemsPerPage));

    expect($listedRepositoriesPage->perPage())
        ->toBe($itemsPerPage);
});

test('of kind keeps a repository whose composer.json has the type of the kind', function (): void {
    $libraryRepository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $libraryRepository->id,
        'type' => 'library',
    ]);

    $libraryRepositories = Repository::query()
        ->ofKind(RepositoryKind::LIBRARY)
        ->get();

    expect($libraryRepositories->sole()->is($libraryRepository))
        ->toBeTrue();
});

test('of kind leaves out a repository whose composer.json has the type of another kind', function (): void {
    $projectRepository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $projectRepository->id,
        'type' => 'project',
    ]);

    $libraryRepositories = Repository::query()
        ->ofKind(RepositoryKind::LIBRARY)
        ->get();

    expect($libraryRepositories)
        ->toBeEmpty();
});

test('of kind leaves out a repository whose composer.json was removed', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => null]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'library',
    ]);

    $libraryRepositories = Repository::query()
        ->ofKind(RepositoryKind::LIBRARY)
        ->get();

    expect($libraryRepositories)
        ->toBeEmpty();
});

test('of other kind keeps a repository without a composer.json', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => null]);

    $otherRepositories = Repository::query()
        ->ofKind(RepositoryKind::OTHER)
        ->get();

    expect($otherRepositories->sole()->is($repository))
        ->toBeTrue();
});

test('of other kind keeps a repository whose composer.json has no type of a kind', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => fake()->optional()->passthrough('metapackage'),
    ]);

    $otherRepositories = Repository::query()
        ->ofKind(RepositoryKind::OTHER)
        ->get();

    expect($otherRepositories->sole()->is($repository))
        ->toBeTrue();
});

test('of other kind leaves out a repository whose composer.json has the type of a kind', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => fake()->randomElement(['library', 'project']),
    ]);

    $otherRepositories = Repository::query()
        ->ofKind(RepositoryKind::OTHER)
        ->get();

    expect($otherRepositories)
        ->toBeEmpty();
});

test('of visibility keeps a repository of the visibility', function (): void {
    $privateRepository = Repository::factory()->create(['visibility' => RepositoryVisibility::PRIVATE]);

    $privateRepositories = Repository::query()
        ->ofVisibility(RepositoryVisibility::PRIVATE)
        ->get();

    expect($privateRepositories->sole()->is($privateRepository))
        ->toBeTrue();
});

test('of visibility leaves out a repository of another visibility', function (): void {
    Repository::factory()->create(['visibility' => RepositoryVisibility::PUBLIC]);

    $privateRepositories = Repository::query()
        ->ofVisibility(RepositoryVisibility::PRIVATE)
        ->get();

    expect($privateRepositories)
        ->toBeEmpty();
});

test('package json out of date keeps a repository whose package.json changed', function (): void {
    $repository = Repository::factory()->create(['package_json_version' => fake()->unique()->sha1()]);
    PackageJson::factory()->create([
        'repository_id' => $repository->id,
        'version' => fake()->unique()->sha1(),
    ]);

    $repositoriesWithPackageJsonOutOfDate = Repository::query()
        ->packageJsonOutOfDate()
        ->get();

    expect($repositoriesWithPackageJsonOutOfDate->sole()->is($repository))
        ->toBeTrue();
});

test('package json out of date keeps a repository whose package.json was removed', function (): void {
    $repository = Repository::factory()->create(['package_json_version' => null]);
    PackageJson::factory()->create(['repository_id' => $repository->id]);

    $repositoriesWithPackageJsonOutOfDate = Repository::query()
        ->packageJsonOutOfDate()
        ->get();

    expect($repositoriesWithPackageJsonOutOfDate->sole()->is($repository))
        ->toBeTrue();
});

test('package json out of date leaves out a repository whose package.json is unchanged', function (): void {
    $repository = Repository::factory()->create(['package_json_version' => fake()->sha1()]);
    PackageJson::factory()->create([
        'repository_id' => $repository->id,
        'version' => $repository->package_json_version,
    ]);

    $repositoriesWithPackageJsonOutOfDate = Repository::query()
        ->packageJsonOutOfDate()
        ->get();

    expect($repositoriesWithPackageJsonOutOfDate)
        ->toBeEmpty();
});

test('package json out of date leaves out a repository that never had a package.json', function (): void {
    Repository::factory()->create(['package_json_version' => null]);

    $repositoriesWithPackageJsonOutOfDate = Repository::query()
        ->packageJsonOutOfDate()
        ->get();

    expect($repositoriesWithPackageJsonOutOfDate)
        ->toBeEmpty();
});

test('package lock out of date keeps a repository whose package-lock.json changed', function (): void {
    $repository = Repository::factory()->create(['package_lock_version' => fake()->unique()->sha1()]);
    PackageLock::factory()->create([
        'repository_id' => $repository->id,
        'version' => fake()->unique()->sha1(),
    ]);

    $repositoriesWithPackageLockOutOfDate = Repository::query()
        ->packageLockOutOfDate()
        ->get();

    expect($repositoriesWithPackageLockOutOfDate->sole()->is($repository))
        ->toBeTrue();
});

test('package lock out of date keeps a repository whose package-lock.json was removed', function (): void {
    $repository = Repository::factory()->create(['package_lock_version' => null]);
    PackageLock::factory()->create(['repository_id' => $repository->id]);

    $repositoriesWithPackageLockOutOfDate = Repository::query()
        ->packageLockOutOfDate()
        ->get();

    expect($repositoriesWithPackageLockOutOfDate->sole()->is($repository))
        ->toBeTrue();
});

test('package lock out of date leaves out a repository whose package-lock.json is unchanged', function (): void {
    $repository = Repository::factory()->create(['package_lock_version' => fake()->sha1()]);
    PackageLock::factory()->create([
        'repository_id' => $repository->id,
        'version' => $repository->package_lock_version,
    ]);

    $repositoriesWithPackageLockOutOfDate = Repository::query()
        ->packageLockOutOfDate()
        ->get();

    expect($repositoriesWithPackageLockOutOfDate)
        ->toBeEmpty();
});

test('package lock out of date leaves out a repository that never had a package-lock.json', function (): void {
    Repository::factory()->create(['package_lock_version' => null]);

    $repositoriesWithPackageLockOutOfDate = Repository::query()
        ->packageLockOutOfDate()
        ->get();

    expect($repositoriesWithPackageLockOutOfDate)
        ->toBeEmpty();
});

test('with sites of source keeps a repository with a site of the source', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    $site = Site::factory()->create(['repository_url' => $repository->source_url]);

    $repositoriesWithSitesOfSource = Repository::query()
        ->withSitesOfSource($site->source)
        ->get();

    expect($repositoriesWithSitesOfSource->sole()->is($repository))
        ->toBeTrue();
});

test('with sites of source leaves out a repository with only sites of another source', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'source' => fake()->unique()->slug(),
    ]);

    $repositoriesWithSitesOfSource = Repository::query()
        ->withSitesOfSource(fake()->unique()->slug())
        ->get();

    expect($repositoriesWithSitesOfSource)
        ->toBeEmpty();
});

test('visibility filter options count the repositories per visibility in display order', function (): void {
    Repository::factory()->create(['visibility' => RepositoryVisibility::INTERNAL]);
    Repository::factory()
        ->count(2)
        ->create(['visibility' => RepositoryVisibility::PUBLIC]);

    $visibilityFilterOptions = Repository::query()->visibilityFilterOptions($this->application()->make(Translator::class));

    expect($visibilityFilterOptions->all())
        ->toEqual([
            new FilterOption('Public', 2, [RepositoryFilter::VISIBILITY_PARAMETER => RepositoryVisibility::PUBLIC->value], null),
            new FilterOption('Private', 0, [RepositoryFilter::VISIBILITY_PARAMETER => RepositoryVisibility::PRIVATE->value], null),
            new FilterOption('Internal', 1, [RepositoryFilter::VISIBILITY_PARAMETER => RepositoryVisibility::INTERNAL->value], null),
        ]);
});

test('kind filter options count the repositories per kind in display order', function (): void {
    Repository::factory()->create(['composer_json_version' => null]);
    $projectRepository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $projectRepository->id, 'type' => 'project']);
    $otherProjectRepository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $otherProjectRepository->id, 'type' => 'project']);

    $kindFilterOptions = Repository::query()->kindFilterOptions($this->application()->make(Translator::class));

    expect($kindFilterOptions->all())
        ->toEqual([
            new FilterOption('Project', 2, [RepositoryFilter::KIND_PARAMETER => RepositoryKind::PROJECT->value], null),
            new FilterOption('Library', 0, [RepositoryFilter::KIND_PARAMETER => RepositoryKind::LIBRARY->value], null),
            new FilterOption('Other', 1, [RepositoryFilter::KIND_PARAMETER => RepositoryKind::OTHER->value], null),
        ]);
});

test('of php constraint keeps a repository whose composer.json requires the php constraint', function (): void {
    $phpConstraint = fake()->numerify('^#.#');
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $repository->id, 'php_constraint' => $phpConstraint]);

    $repositoriesOfPhpConstraint = Repository::query()
        ->ofPhpConstraint($phpConstraint)
        ->get();

    expect($repositoriesOfPhpConstraint->sole()->is($repository))
        ->toBeTrue();
});

test('of php constraint leaves out a repository whose composer.json requires another php constraint', function (): void {
    $phpConstraint = fake()->unique()->numerify('^#.#');
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $repository->id, 'php_constraint' => fake()->unique()->numerify('^#.#')]);

    $repositoriesOfPhpConstraint = Repository::query()
        ->ofPhpConstraint($phpConstraint)
        ->get();

    expect($repositoriesOfPhpConstraint)
        ->toBeEmpty();
});

test('of php constraint leaves out a repository whose composer.json was removed', function (): void {
    $phpConstraint = fake()->numerify('^#.#');
    $repository = Repository::factory()->create(['composer_json_version' => null]);
    ComposerJson::factory()->create(['repository_id' => $repository->id, 'php_constraint' => $phpConstraint]);

    $repositoriesOfPhpConstraint = Repository::query()
        ->ofPhpConstraint($phpConstraint)
        ->get();

    expect($repositoriesOfPhpConstraint)
        ->toBeEmpty();
});

test('php constraint filter options count the repositories per php constraint, highest first', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $repository->id, 'php_constraint' => '^8.3']);
    $otherRepository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $otherRepository->id, 'php_constraint' => '^8.3']);
    $newerRepository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $newerRepository->id, 'php_constraint' => '^8.4']);

    $phpConstraintFilterOptions = Repository::query()->phpConstraintFilterOptions();

    expect($phpConstraintFilterOptions->all())
        ->toEqual([
            new FilterOption('^8.4', 1, [RepositoryFilter::PHP_CONSTRAINT_PARAMETER => '^8.4'], null),
            new FilterOption('^8.3', 2, [RepositoryFilter::PHP_CONSTRAINT_PARAMETER => '^8.3'], null),
        ]);
});

test('php constraint filter options leave out a composer.json without a php constraint', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $repository->id, 'php_constraint' => null]);

    $phpConstraintFilterOptions = Repository::query()->phpConstraintFilterOptions();

    expect($phpConstraintFilterOptions)
        ->toBeEmpty();
});

test('php constraint filter options leave out a composer.json that was removed', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => null]);
    ComposerJson::factory()->create(['repository_id' => $repository->id, 'php_constraint' => fake()->numerify('^#.#')]);

    $phpConstraintFilterOptions = Repository::query()->phpConstraintFilterOptions();

    expect($phpConstraintFilterOptions)
        ->toBeEmpty();
});
