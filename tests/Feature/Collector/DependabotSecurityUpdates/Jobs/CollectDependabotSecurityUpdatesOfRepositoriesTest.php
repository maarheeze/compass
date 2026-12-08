<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\DependabotSecurityUpdates\Jobs\CollectDependabotSecurityUpdates;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\Jobs\CollectDependabotSecurityUpdatesOfRepositories;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

test('handle adds the collection of the dependabot security updates of a collected repository of its source to its batch', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repository = Repository::factory()->create([
        'source' => $source,
        'missing_at' => null,
    ]);

    [$collectDependabotSecurityUpdatesOfRepositories, $batchFake] = new CollectDependabotSecurityUpdatesOfRepositories($source)->withFakeBatch();
    $this->application()->call([$collectDependabotSecurityUpdatesOfRepositories, 'handle']);

    $addedRepositoryIds = array_map(
        static function (mixed $collectDependabotSecurityUpdates): Uuid {
            return Assert::isInstanceOf($collectDependabotSecurityUpdates, CollectDependabotSecurityUpdates::class)->repository->id;
        },
        $batchFake->added,
    );

    expect($addedRepositoryIds)
        ->toEqual([$repository->id]);
});

test('handle leaves out a missing repository', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    Repository::factory()->create([
        'source' => $source,
        'missing_at' => fake()->dateTime(),
    ]);

    [$collectDependabotSecurityUpdatesOfRepositories, $batchFake] = new CollectDependabotSecurityUpdatesOfRepositories($source)->withFakeBatch();
    $this->application()->call([$collectDependabotSecurityUpdatesOfRepositories, 'handle']);

    expect($batchFake->added)
        ->toBe([]);
});

test('handle leaves out a repository of another source', function (): void {
    $source = fake()->unique()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    Repository::factory()->create([
        'source' => fake()->unique()->slug(),
        'missing_at' => null,
    ]);

    [$collectDependabotSecurityUpdatesOfRepositories, $batchFake] = new CollectDependabotSecurityUpdatesOfRepositories($source)->withFakeBatch();
    $this->application()->call([$collectDependabotSecurityUpdatesOfRepositories, 'handle']);

    expect($batchFake->added)
        ->toBe([]);
});

test('handle refuses a source without a dependabot security updates collector', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => fake()->slug(),
        ],
    ]);
    Repository::factory()->create(['source' => $source]);

    [$collectDependabotSecurityUpdatesOfRepositories] = new CollectDependabotSecurityUpdatesOfRepositories($source)->withFakeBatch();
    $this->application()->call([$collectDependabotSecurityUpdatesOfRepositories, 'handle']);
})->throws(InvalidArgumentException::class);

test('lock key is the source', function (): void {
    $source = fake()->slug();

    $collectDependabotSecurityUpdatesOfRepositories = new CollectDependabotSecurityUpdatesOfRepositories($source);
    $lockKey = $collectDependabotSecurityUpdatesOfRepositories->lockKey();

    expect($lockKey)
        ->toBe($source);
});
