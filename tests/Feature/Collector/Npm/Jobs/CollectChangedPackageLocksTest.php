<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Npm\Jobs\CollectChangedPackageLocks;
use Maarheeze\Compass\Collector\Npm\Jobs\CollectPackageLock;
use Maarheeze\Compass\Models\PackageLock;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

test('handle adds collect package lock when its version differs from the collected one', function (): void {
    $runId = Uuid::generate();
    $repository = Repository::factory()->create([
        'run_id' => $runId,
        'package_lock_version' => fake()->unique()->sha1(),
    ]);
    PackageLock::factory()->create([
        'repository_id' => $repository->id,
        'version' => fake()->unique()->sha1(),
    ]);

    $collectChangedPackageLocks = new CollectChangedPackageLocks($runId, fake()->slug());
    [$collectChangedPackageLocks, $batchFake] = $collectChangedPackageLocks->withFakeBatch();
    $this->application()->call([$collectChangedPackageLocks, 'handle']);

    $addedRepositoryIds = array_map(
        static function (mixed $collectPackageLock): Uuid {
            return Assert::isInstanceOf($collectPackageLock, CollectPackageLock::class)->repository->id;
        },
        $batchFake->added,
    );

    expect($addedRepositoryIds)
        ->toEqual([$repository->id]);
});

test('handle adds collect package lock when the package lock is gone', function (): void {
    $runId = Uuid::generate();
    $repository = Repository::factory()->create([
        'run_id' => $runId,
        'package_lock_version' => null,
    ]);
    PackageLock::factory()->create(['repository_id' => $repository->id]);

    $collectChangedPackageLocks = new CollectChangedPackageLocks($runId, fake()->slug());
    [$collectChangedPackageLocks, $batchFake] = $collectChangedPackageLocks->withFakeBatch();
    $this->application()->call([$collectChangedPackageLocks, 'handle']);

    $addedRepositoryIds = array_map(
        static function (mixed $collectPackageLock): Uuid {
            return Assert::isInstanceOf($collectPackageLock, CollectPackageLock::class)->repository->id;
        },
        $batchFake->added,
    );

    expect($addedRepositoryIds)
        ->toEqual([$repository->id]);
});

test('handle does not add collect package lock when its version is the collected one', function (): void {
    $runId = Uuid::generate();
    $repository = Repository::factory()->create([
        'run_id' => $runId,
        'package_lock_version' => fake()->sha1(),
    ]);
    PackageLock::factory()->create([
        'repository_id' => $repository->id,
        'version' => $repository->package_lock_version,
    ]);

    $collectChangedPackageLocks = new CollectChangedPackageLocks($runId, fake()->slug());
    [$collectChangedPackageLocks, $batchFake] = $collectChangedPackageLocks->withFakeBatch();
    $this->application()->call([$collectChangedPackageLocks, 'handle']);

    expect($batchFake->added)
        ->toBeEmpty();
});

test('handle does not add collect package lock for a repository without one', function (): void {
    $runId = Uuid::generate();
    Repository::factory()->create([
        'run_id' => $runId,
        'package_lock_version' => null,
    ]);

    $collectChangedPackageLocks = new CollectChangedPackageLocks($runId, fake()->slug());
    [$collectChangedPackageLocks, $batchFake] = $collectChangedPackageLocks->withFakeBatch();
    $this->application()->call([$collectChangedPackageLocks, 'handle']);

    expect($batchFake->added)
        ->toBeEmpty();
});

test('handle ignores repositories of another run', function (): void {
    Repository::factory()->create([
        'run_id' => Uuid::generate(),
        'package_lock_version' => fake()->sha1(),
    ]);

    $collectChangedPackageLocks = new CollectChangedPackageLocks(Uuid::generate(), fake()->slug());
    [$collectChangedPackageLocks, $batchFake] = $collectChangedPackageLocks->withFakeBatch();
    $this->application()->call([$collectChangedPackageLocks, 'handle']);

    expect($batchFake->added)
        ->toBeEmpty();
});

test('lock key is the source', function (): void {
    $source = fake()->slug();

    $collectChangedPackageLocks = new CollectChangedPackageLocks(Uuid::generate(), $source);
    $lockKey = $collectChangedPackageLocks->lockKey();

    expect($lockKey)
        ->toBe($source);
});
