<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Dependabot\DependabotRulesChecker;
use Maarheeze\Compass\Analyser\Dependabot\PackageEcosystem;
use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;

test('is applicable is true for npm with rules and an npm entry in the dependabot yml', function (): void {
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
        'npm' => ['directory' => 'required'],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    DependabotYml::factory()
        ->updatingPackageEcosystem('npm')
        ->create(['repository_id' => $repository->id]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $isApplicable = $dependabotRulesChecker->isApplicable($repository, PackageEcosystem::NPM);

    expect($isApplicable)
        ->toBeTrue();
});

test('is applicable is false for npm without rules', function (): void {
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
        'composer' => ['directory' => 'required'],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    DependabotYml::factory()
        ->updatingPackageEcosystem('npm')
        ->create(['repository_id' => $repository->id]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $isApplicable = $dependabotRulesChecker->isApplicable($repository, PackageEcosystem::NPM);

    expect($isApplicable)
        ->toBeFalse();
});

test('is applicable is false for npm without a package lock', function (): void {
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
        'npm' => ['directory' => 'required'],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => null,
        'source' => $source,
    ]);
    DependabotYml::factory()
        ->updatingPackageEcosystem('npm')
        ->create(['repository_id' => $repository->id]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $isApplicable = $dependabotRulesChecker->isApplicable($repository, PackageEcosystem::NPM);

    expect($isApplicable)
        ->toBeFalse();
});

test('is applicable is false for npm when the dependabot yml leaves it out', function (): void {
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
        'npm' => ['directory' => 'required'],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    DependabotYml::factory()
        ->updatingPackageEcosystem('composer')
        ->create(['repository_id' => $repository->id]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $isApplicable = $dependabotRulesChecker->isApplicable($repository, PackageEcosystem::NPM);

    expect($isApplicable)
        ->toBeFalse();
});

test('breaks rules is true when an entry covering the default branch breaks a rule', function (): void {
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
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => 'npm',
                'directory' => '/',
                'allow' => [['dependency-type' => 'all']],
            ]),
        ]),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $breaksRules = $dependabotRulesChecker->breaksRules($repository, PackageEcosystem::NPM);

    expect($breaksRules)
        ->toBeTrue();
});

test('breaks rules is true when an entry targeting the default branch breaks a rule', function (): void {
    $defaultBranch = fake()->slug();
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
        'default_branch' => $defaultBranch,
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => 'npm',
                'directory' => '/',
                'target-branch' => $defaultBranch,
                'allow' => [['dependency-type' => 'all']],
            ]),
        ]),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $breaksRules = $dependabotRulesChecker->breaksRules($repository, PackageEcosystem::NPM);

    expect($breaksRules)
        ->toBeTrue();
});

test('breaks rules is false when every entry follows the rules', function (): void {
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
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => 'npm',
                'directory' => '/',
                'allow' => [['dependency-type' => 'direct']],
            ]),
        ]),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $breaksRules = $dependabotRulesChecker->breaksRules($repository, PackageEcosystem::NPM);

    expect($breaksRules)
        ->toBeFalse();
});

test('breaks rules is false when only an entry for another branch breaks a rule', function (): void {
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
        'default_branch' => fake()->unique()->slug(),
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => 'npm',
                'directory' => '/',
                'target-branch' => fake()->unique()->slug(),
                'allow' => [['dependency-type' => 'all']],
            ]),
        ]),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $breaksRules = $dependabotRulesChecker->breaksRules($repository, PackageEcosystem::NPM);

    expect($breaksRules)
        ->toBeFalse();
});

test('breaks rules is false when only an entry of another package ecosystem breaks a rule', function (): void {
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
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => 'npm',
                'directory' => '/',
                'allow' => [['dependency-type' => 'direct']],
            ]),
            new DependabotUpdateEntry([
                'package-ecosystem' => 'composer',
                'directory' => '/',
                'allow' => [['dependency-type' => 'all']],
            ]),
        ]),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $breaksRules = $dependabotRulesChecker->breaksRules($repository, PackageEcosystem::NPM);

    expect($breaksRules)
        ->toBeFalse();
});

test('breaks rules is false when the rules do not apply', function (): void {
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
        'package_lock_version' => null,
        'source' => $source,
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => 'npm',
                'directory' => '/',
                'allow' => [['dependency-type' => 'all']],
            ]),
        ]),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $breaksRules = $dependabotRulesChecker->breaksRules($repository, PackageEcosystem::NPM);

    expect($breaksRules)
        ->toBeFalse();
});

test('broken rule messages are grouped by the setting that breaks a rule', function (): void {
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
        'npm' => [
            'allow.*.dependency-type' => 'not_in:all',
            'ignore' => 'prohibited',
        ],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    $dependabotUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => 'npm',
        'directory' => '/',
        'allow' => [['dependency-type' => 'all']],
        'ignore' => [['dependency-name' => fake()->slug()]],
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([$dependabotUpdateEntry]),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $brokenRuleMessages = $dependabotRulesChecker->brokenRuleMessages($repository, $dependabotUpdateEntry);

    expect($brokenRuleMessages->keys()->all())
        ->toEqualCanonicalizing(['allow.0.dependency-type', 'ignore']);
});

test('broken rule messages are empty for an entry that follows the rules', function (): void {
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
        'allow' => [['dependency-type' => 'direct']],
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([$dependabotUpdateEntry]),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $brokenRuleMessages = $dependabotRulesChecker->brokenRuleMessages($repository, $dependabotUpdateEntry);

    expect($brokenRuleMessages)
        ->toBeEmpty();
});

test('broken rule messages are empty for an entry of a package ecosystem compass does not check', function (): void {
    $this->setConfiguration('compass.dependabot', [
        'npm' => ['directory' => 'in:/'],
    ]);
    $repository = Repository::factory()->create();
    $dependabotUpdateEntry = new DependabotUpdateEntry([
        'package-ecosystem' => 'github-actions',
        'directory' => sprintf('/%s', fake()->slug()),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $brokenRuleMessages = $dependabotRulesChecker->brokenRuleMessages($repository, $dependabotUpdateEntry);

    expect($brokenRuleMessages)
        ->toBeEmpty();
});

test('breaks any rule is true when an entry of the dependabot yml breaks a rule', function (): void {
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
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => 'npm',
                'directory' => '/',
                'allow' => [['dependency-type' => 'all']],
            ]),
        ]),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $breaksAnyRule = $dependabotRulesChecker->breaksAnyRule($repository);

    expect($breaksAnyRule)
        ->toBeTrue();
});

test('breaks any rule is false when every entry of the dependabot yml follows the rules', function (): void {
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
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => 'npm',
                'directory' => '/',
                'allow' => [['dependency-type' => 'direct']],
            ]),
        ]),
    ]);

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $breaksAnyRule = $dependabotRulesChecker->breaksAnyRule($repository);

    expect($breaksAnyRule)
        ->toBeFalse();
});

test('breaks any rule is false without a dependabot yml', function (): void {
    $this->setConfiguration('compass.dependabot', [
        'npm' => ['allow.*.dependency-type' => 'not_in:all'],
    ]);
    $repository = Repository::factory()->create();

    $dependabotRulesChecker = $this->application()->make(DependabotRulesChecker::class);
    $breaksAnyRule = $dependabotRulesChecker->breaksAnyRule($repository);

    expect($breaksAnyRule)
        ->toBeFalse();
});
