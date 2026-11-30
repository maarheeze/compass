<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\Composer\Jobs\CollectChangedComposerJsons;
use Maarheeze\Compass\Collector\Composer\Jobs\CollectChangedComposerLocks;
use Maarheeze\Compass\Collector\Dependabot\Jobs\CollectChangedDependabotYmls;
use Maarheeze\Compass\Collector\Events\PackageJsonChanged;
use Maarheeze\Compass\Collector\Events\RepositoriesCollected;
use Maarheeze\Compass\Collector\Repositories\Jobs\CollectRepositories;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Uuid\Uuid;

test('handle stores the repositories of the page', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repositoryResponse = [
        'id' => fake()->sha1(),
        'name' => fake()->slug(),
        'nameWithOwner' => sprintf('%s/%s', fake()->slug(), fake()->slug()),
        'url' => fake()->url(),
        'visibility' => fake()->randomElement(['INTERNAL', 'PRIVATE', 'PUBLIC']),
        'defaultBranchRef' => [
            'name' => fake()->word(),
            'target' => [
                'oid' => fake()->sha1(),
                'committedDate' => fake()->iso8601(),
            ],
        ],
        'composerJson' => null,
        'composerLock' => null,
        'packageJson' => null,
        'dependabotYml' => null,
    ];
    $runId = Uuid::generate();
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    'organization' => [
                        'repositories' => [
                            'pageInfo' => [
                                'hasNextPage' => false,
                                'endCursor' => null,
                            ],
                            'nodes' => [$repositoryResponse],
                        ],
                    ],
                ],
            ]),
        ]);

    [$collectRepositories] = new CollectRepositories($runId, $source)->withFakeBatch();
    $this->application()->call([$collectRepositories, 'handle']);

    $this->assertDatabaseHas(Repository::class, [
        'source' => $source,
        'name' => $repositoryResponse['name'],
        'run_id' => $runId,
    ]);
});

test('handle marks the repositories of another run missing on the last page', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repository = Repository::factory()->create(['source' => $source]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    'organization' => [
                        'repositories' => [
                            'pageInfo' => [
                                'hasNextPage' => false,
                                'endCursor' => null,
                            ],
                            'nodes' => [],
                        ],
                    ],
                ],
            ]),
        ]);

    [$collectRepositories] = new CollectRepositories(Uuid::generate(), $source)->withFakeBatch();
    $this->application()->call([$collectRepositories, 'handle']);

    expect($repository->refresh()->missing_at)
        ->toBeInstanceOf(CarbonImmutable::class);
});

test('handle adds the collection of the composer files and dependabot yml to its batch', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    'organization' => [
                        'repositories' => [
                            'pageInfo' => [
                                'hasNextPage' => false,
                                'endCursor' => null,
                            ],
                            'nodes' => [],
                        ],
                    ],
                ],
            ]),
        ]);

    [$collectRepositories, $batchFake] = new CollectRepositories(Uuid::generate(), $source)->withFakeBatch();
    $this->application()->call([$collectRepositories, 'handle']);

    expect(array_map(get_debug_type(...), $batchFake->added))
        ->toBe([
            CollectChangedComposerJsons::class,
            CollectChangedComposerLocks::class,
            CollectChangedDependabotYmls::class,
        ]);
});

test('handle refuses a source without a repositories collector', function (): void {
    $key = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $key => [
            'driver' => fake()->slug(),
        ],
    ]);

    [$collectRepositories] = new CollectRepositories(Uuid::generate(), $key)->withFakeBatch();
    $this->application()->call([$collectRepositories, 'handle']);
})->throws(InvalidArgumentException::class);

test('handle raises repositories collected', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    'organization' => [
                        'repositories' => [
                            'pageInfo' => [
                                'hasNextPage' => false,
                                'endCursor' => null,
                            ],
                            'nodes' => [],
                        ],
                    ],
                ],
            ]),
        ]);

    [$collectRepositories] = new CollectRepositories(Uuid::generate(), $source)->withFakeBatch();
    $this->application()->call([$collectRepositories, 'handle']);

    $eventFake->assertDispatched(
        RepositoriesCollected::class,
        static function (RepositoriesCollected $repositoriesCollected) use ($source): bool {
            return $repositoriesCollected->source === $source;
        },
    );
});

test('handle raises package json changed for a repository whose package json version changed', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);
    $repositoryResponse = [
        'id' => fake()->sha1(),
        'name' => fake()->slug(),
        'nameWithOwner' => sprintf('%s/%s', fake()->slug(), fake()->slug()),
        'url' => fake()->url(),
        'visibility' => fake()->randomElement(['INTERNAL', 'PRIVATE', 'PUBLIC']),
        'defaultBranchRef' => [
            'name' => fake()->word(),
            'target' => [
                'oid' => fake()->sha1(),
                'committedDate' => fake()->iso8601(),
            ],
        ],
        'composerJson' => null,
        'composerLock' => null,
        'packageJson' => [
            'oid' => fake()->sha1(),
        ],
        'dependabotYml' => null,
    ];
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    'organization' => [
                        'repositories' => [
                            'pageInfo' => [
                                'hasNextPage' => false,
                                'endCursor' => null,
                            ],
                            'nodes' => [$repositoryResponse],
                        ],
                    ],
                ],
            ]),
        ]);

    [$collectRepositories] = new CollectRepositories(Uuid::generate(), $source)->withFakeBatch();
    $this->application()->call([$collectRepositories, 'handle']);

    $eventFake->assertDispatched(PackageJsonChanged::class, static function (PackageJsonChanged $packageJsonChanged) use ($repositoryResponse): bool {
        return $packageJsonChanged->repository->external_id === $repositoryResponse['id'];
    });
});

test('lock key is the source', function (): void {
    $source = fake()->slug();

    $collectRepositories = new CollectRepositories(Uuid::generate(), $source);
    $lockKey = $collectRepositories->lockKey();

    expect($lockKey)
        ->toBe($source);
});
