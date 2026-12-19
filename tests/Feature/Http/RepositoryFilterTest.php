<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Analyser\Composer\RepositoryKind;
use Maarheeze\Compass\Collector\Repositories\RepositoryVisibility;
use Maarheeze\Compass\Http\RepositoryFilter;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\FilterOption;

test('repositories without a filter are all the repositories', function (): void {
    $repositories = Repository::factory()
        ->count(2)
        ->create();
    $repositoryFilter = new RepositoryFilter(null, null, null);

    $filteredRepositories = $repositoryFilter->repositories(Repository::query())->get();

    expect($filteredRepositories->modelKeys())
        ->toEqualCanonicalizing($repositories->modelKeys());
});

test('repositories on a kind and a visibility are the repositories of both', function (): void {
    $matchingRepository = Repository::factory()->create([
        'composer_json_version' => null,
        'visibility' => RepositoryVisibility::PRIVATE,
    ]);
    Repository::factory()->create([
        'composer_json_version' => null,
        'visibility' => RepositoryVisibility::PUBLIC,
    ]);
    $libraryRepository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'visibility' => RepositoryVisibility::PRIVATE,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $libraryRepository->id,
        'type' => 'library',
    ]);
    $repositoryFilter = new RepositoryFilter(RepositoryKind::OTHER, RepositoryVisibility::PRIVATE, null);

    $filteredRepositories = $repositoryFilter->repositories(Repository::query())->get();

    expect($filteredRepositories->sole()->is($matchingRepository))
        ->toBeTrue();
});

test('kind filter is filtered on the kind', function (): void {
    $repositoryFilter = new RepositoryFilter(null, null, null);

    $kindFilter = $repositoryFilter->kindFilter(Repository::query(), $this->application()->make(Translator::class));

    expect($kindFilter->parameterNames)
        ->toBe([RepositoryFilter::KIND_PARAMETER]);
});

test('kind filter counts only the repositories of the chosen visibility', function (): void {
    Repository::factory()->create([
        'composer_json_version' => null,
        'visibility' => RepositoryVisibility::PUBLIC,
    ]);
    Repository::factory()->create([
        'composer_json_version' => null,
        'visibility' => RepositoryVisibility::PRIVATE,
    ]);
    $repositoryFilter = new RepositoryFilter(null, RepositoryVisibility::PRIVATE, null);

    $kindFilter = $repositoryFilter->kindFilter(Repository::query(), $this->application()->make(Translator::class));

    $otherOption = $kindFilter->options->firstOrFail(static function (FilterOption $filterOption): bool {
        return $filterOption->queryParameters === [RepositoryFilter::KIND_PARAMETER => RepositoryKind::OTHER->value];
    });
    expect($otherOption->count)
        ->toBe(1);
});

test('kind filter counts the repositories of every kind on a chosen kind', function (): void {
    Repository::factory()->create(['composer_json_version' => null]);
    $repositoryFilter = new RepositoryFilter(RepositoryKind::PROJECT, null, null);

    $kindFilter = $repositoryFilter->kindFilter(Repository::query(), $this->application()->make(Translator::class));

    $otherOption = $kindFilter->options->firstOrFail(static function (FilterOption $filterOption): bool {
        return $filterOption->queryParameters === [RepositoryFilter::KIND_PARAMETER => RepositoryKind::OTHER->value];
    });
    expect($otherOption->count)
        ->toBe(1);
});

test('visibility filter is filtered on the visibility', function (): void {
    $repositoryFilter = new RepositoryFilter(null, null, null);

    $visibilityFilter = $repositoryFilter->visibilityFilter(Repository::query(), $this->application()->make(Translator::class));

    expect($visibilityFilter->parameterNames)
        ->toBe([RepositoryFilter::VISIBILITY_PARAMETER]);
});

test('visibility filter counts only the repositories of the chosen kind', function (): void {
    Repository::factory()->create([
        'composer_json_version' => null,
        'visibility' => RepositoryVisibility::PUBLIC,
    ]);
    $repositoryFilter = new RepositoryFilter(RepositoryKind::PROJECT, null, null);

    $visibilityFilter = $repositoryFilter->visibilityFilter(Repository::query(), $this->application()->make(Translator::class));

    $publicOption = $visibilityFilter->options->firstOrFail(static function (FilterOption $filterOption): bool {
        return $filterOption->queryParameters === [RepositoryFilter::VISIBILITY_PARAMETER => RepositoryVisibility::PUBLIC->value];
    });
    expect($publicOption->count)
        ->toBe(0);
});

test('visibility filter counts the repositories of every visibility on a chosen visibility', function (): void {
    Repository::factory()->create(['visibility' => RepositoryVisibility::PUBLIC]);
    $repositoryFilter = new RepositoryFilter(null, RepositoryVisibility::PRIVATE, null);

    $visibilityFilter = $repositoryFilter->visibilityFilter(Repository::query(), $this->application()->make(Translator::class));

    $publicOption = $visibilityFilter->options->firstOrFail(static function (FilterOption $filterOption): bool {
        return $filterOption->queryParameters === [RepositoryFilter::VISIBILITY_PARAMETER => RepositoryVisibility::PUBLIC->value];
    });
    expect($publicOption->count)
        ->toBe(1);
});

test('repositories on a php constraint and a visibility are the repositories of both', function (): void {
    $phpConstraint = fake()->unique()->numerify('^#.#');
    $otherPhpConstraint = fake()->unique()->numerify('^#.#');
    $matchingRepository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'visibility' => RepositoryVisibility::PRIVATE,
    ]);
    ComposerJson::factory()->create(['repository_id' => $matchingRepository->id, 'php_constraint' => $phpConstraint]);
    $otherVisibilityRepository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'visibility' => RepositoryVisibility::PUBLIC,
    ]);
    ComposerJson::factory()->create(['repository_id' => $otherVisibilityRepository->id, 'php_constraint' => $phpConstraint]);
    $otherPhpConstraintRepository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'visibility' => RepositoryVisibility::PRIVATE,
    ]);
    ComposerJson::factory()->create(['repository_id' => $otherPhpConstraintRepository->id, 'php_constraint' => $otherPhpConstraint]);
    $repositoryFilter = new RepositoryFilter(null, RepositoryVisibility::PRIVATE, $phpConstraint);

    $filteredRepositories = $repositoryFilter->repositories(Repository::query())->get();

    expect($filteredRepositories->sole()->is($matchingRepository))
        ->toBeTrue();
});

test('kind filter counts only the repositories of the chosen php constraint', function (): void {
    $phpConstraint = fake()->unique()->numerify('^#.#');
    $otherPhpConstraint = fake()->unique()->numerify('^#.#');
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $repository->id, 'type' => 'library', 'php_constraint' => $phpConstraint]);
    $otherRepository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $otherRepository->id, 'type' => 'library', 'php_constraint' => $otherPhpConstraint]);
    $repositoryFilter = new RepositoryFilter(null, null, $phpConstraint);

    $kindFilter = $repositoryFilter->kindFilter(Repository::query(), $this->application()->make(Translator::class));

    $libraryOption = $kindFilter->options->firstOrFail(static function (FilterOption $filterOption): bool {
        return $filterOption->queryParameters === [RepositoryFilter::KIND_PARAMETER => RepositoryKind::LIBRARY->value];
    });
    expect($libraryOption->count)
        ->toBe(1);
});

test('visibility filter counts only the repositories of the chosen php constraint', function (): void {
    $phpConstraint = fake()->unique()->numerify('^#.#');
    $otherPhpConstraint = fake()->unique()->numerify('^#.#');
    $repository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'visibility' => RepositoryVisibility::PUBLIC,
    ]);
    ComposerJson::factory()->create(['repository_id' => $repository->id, 'php_constraint' => $phpConstraint]);
    $otherRepository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'visibility' => RepositoryVisibility::PUBLIC,
    ]);
    ComposerJson::factory()->create(['repository_id' => $otherRepository->id, 'php_constraint' => $otherPhpConstraint]);
    $repositoryFilter = new RepositoryFilter(null, null, $phpConstraint);

    $visibilityFilter = $repositoryFilter->visibilityFilter(Repository::query(), $this->application()->make(Translator::class));

    $publicOption = $visibilityFilter->options->firstOrFail(static function (FilterOption $filterOption): bool {
        return $filterOption->queryParameters === [RepositoryFilter::VISIBILITY_PARAMETER => RepositoryVisibility::PUBLIC->value];
    });
    expect($publicOption->count)
        ->toBe(1);
});

test('php constraint filter is filtered on the php constraint', function (): void {
    $repositoryFilter = new RepositoryFilter(null, null, null);

    $phpConstraintFilter = $repositoryFilter->phpConstraintFilter(Repository::query(), $this->application()->make(Translator::class));

    expect($phpConstraintFilter->parameterNames)
        ->toBe([RepositoryFilter::PHP_CONSTRAINT_PARAMETER]);
});

test('php constraint filter counts only the repositories of the chosen kind and visibility', function (): void {
    $phpConstraint = fake()->numerify('^#.#');
    $matchingRepository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'visibility' => RepositoryVisibility::PRIVATE,
    ]);
    ComposerJson::factory()->create(['repository_id' => $matchingRepository->id, 'type' => 'library', 'php_constraint' => $phpConstraint]);
    $otherKindRepository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'visibility' => RepositoryVisibility::PRIVATE,
    ]);
    ComposerJson::factory()->create(['repository_id' => $otherKindRepository->id, 'type' => 'project', 'php_constraint' => $phpConstraint]);
    $otherVisibilityRepository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'visibility' => RepositoryVisibility::PUBLIC,
    ]);
    ComposerJson::factory()->create(['repository_id' => $otherVisibilityRepository->id, 'type' => 'library', 'php_constraint' => $phpConstraint]);
    $repositoryFilter = new RepositoryFilter(RepositoryKind::LIBRARY, RepositoryVisibility::PRIVATE, null);

    $phpConstraintFilter = $repositoryFilter->phpConstraintFilter(Repository::query(), $this->application()->make(Translator::class));

    $phpConstraintOption = $phpConstraintFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($phpConstraint): bool {
        return $filterOption->queryParameters === [RepositoryFilter::PHP_CONSTRAINT_PARAMETER => $phpConstraint];
    });
    expect($phpConstraintOption->count)
        ->toBe(1);
});

test('php constraint filter counts the repositories of every php constraint on a chosen php constraint', function (): void {
    $phpConstraint = fake()->unique()->numerify('^#.#');
    $otherPhpConstraint = fake()->unique()->numerify('^#.#');
    $otherRepository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $otherRepository->id, 'php_constraint' => $otherPhpConstraint]);
    $repositoryFilter = new RepositoryFilter(null, null, $phpConstraint);

    $phpConstraintFilter = $repositoryFilter->phpConstraintFilter(Repository::query(), $this->application()->make(Translator::class));

    $otherPhpConstraintOption = $phpConstraintFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($otherPhpConstraint): bool {
        return $filterOption->queryParameters === [RepositoryFilter::PHP_CONSTRAINT_PARAMETER => $otherPhpConstraint];
    });
    expect($otherPhpConstraintOption->count)
        ->toBe(1);
});
