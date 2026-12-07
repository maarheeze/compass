<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Composer\PhpConstraintChecker;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;

test('allows lower than sites compares the constraint with the php version of the sites', function (
    string $phpConstraint,
    string $sitePhpVersion,
    bool $allowsLowerThanSites,
): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'php_constraint' => $phpConstraint,
    ]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'php_version' => $sitePhpVersion,
    ]);

    $phpConstraintChecker = $this->application()->make(PhpConstraintChecker::class);
    $allowsLowerThanSitesAnswer = $phpConstraintChecker->allowsLowerThanSites($repository);

    expect($allowsLowerThanSitesAnswer)
        ->toBe($allowsLowerThanSites);
})->with([
    'caret below' => ['^8.3', '8.4', true],
    'caret on' => ['^8.4', '8.4', false],
    'caret above' => ['^8.4', '8.3', false],
    'minimum below' => ['>=7.4', '8.3', true],
    'alternatives with one below' => ['^8.3 || ^8.4', '8.4', true],
    'patch on the site version' => ['^8.4.1', '8.4', false],
]);

test('allows lower than sites compares the constraint with the lowest php version among the sites', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'php_constraint' => '^8.3',
    ]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'php_version' => '8.4',
    ]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'php_version' => '8.3',
    ]);

    $phpConstraintChecker = $this->application()->make(PhpConstraintChecker::class);
    $allowsLowerThanSites = $phpConstraintChecker->allowsLowerThanSites($repository);

    expect($allowsLowerThanSites)
        ->toBeFalse();
});

test('allows lower than sites is false for a repository without a php constraint', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'php_constraint' => null,
    ]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'php_version' => '8.4',
    ]);

    $phpConstraintChecker = $this->application()->make(PhpConstraintChecker::class);
    $allowsLowerThanSites = $phpConstraintChecker->allowsLowerThanSites($repository);

    expect($allowsLowerThanSites)
        ->toBeFalse();
});

test('is applicable for a collected php constraint and a site with a known php version', function (): void {
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'composer_json_version' => fake()->sha1(),
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'php_constraint' => '^8.3',
    ]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'php_version' => '8.4',
    ]);

    $phpConstraintChecker = $this->application()->make(PhpConstraintChecker::class);
    $isApplicable = $phpConstraintChecker->isApplicable($repository);

    expect($isApplicable)
        ->toBeTrue();
});

test('is applicable is false for a repository without a site with a known php version', function (): void {
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'composer_json_version' => fake()->sha1(),
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'php_constraint' => '^8.3',
    ]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'php_version' => null,
    ]);

    $phpConstraintChecker = $this->application()->make(PhpConstraintChecker::class);
    $isApplicable = $phpConstraintChecker->isApplicable($repository);

    expect($isApplicable)
        ->toBeFalse();
});

test('is applicable is false for a repository without a composer json', function (): void {
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'composer_json_version' => null,
    ]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'php_version' => '8.4',
    ]);

    $phpConstraintChecker = $this->application()->make(PhpConstraintChecker::class);
    $isApplicable = $phpConstraintChecker->isApplicable($repository);

    expect($isApplicable)
        ->toBeFalse();
});
