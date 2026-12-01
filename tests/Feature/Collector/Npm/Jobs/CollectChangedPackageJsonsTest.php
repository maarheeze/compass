<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Npm\Jobs\CollectChangedPackageJsons;
use Maarheeze\Compass\Collector\Npm\Jobs\CollectPackageJson;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

test('handle adds collect package json when its version differs from the collected one', function (): void {
    $runId = Uuid::generate();
    $repository = Repository::factory()->create([
        'run_id' => $runId,
        'package_json_version' => fake()->unique()->sha1(),
    ]);
    PackageJson::factory()->create([
        'repository_id' => $repository->id,
        'version' => fake()->unique()->sha1(),
    ]);

    $collectChangedPackageJsons = new CollectChangedPackageJsons($runId, fake()->slug());
    [$collectChangedPackageJsons, $batchFake] = $collectChangedPackageJsons->withFakeBatch();
    $this->application()->call([$collectChangedPackageJsons, 'handle']);

    $addedRepositoryIds = array_map(
        static function (mixed $collectPackageJson): Uuid {
            return Assert::isInstanceOf($collectPackageJson, CollectPackageJson::class)->repository->id;
        },
        $batchFake->added,
    );

    expect($addedRepositoryIds)
        ->toEqual([$repository->id]);
});

test('handle adds collect package json when the package json is gone', function (): void {
    $runId = Uuid::generate();
    $repository = Repository::factory()->create([
        'run_id' => $runId,
        'package_json_version' => null,
    ]);
    PackageJson::factory()->create(['repository_id' => $repository->id]);

    $collectChangedPackageJsons = new CollectChangedPackageJsons($runId, fake()->slug());
    [$collectChangedPackageJsons, $batchFake] = $collectChangedPackageJsons->withFakeBatch();
    $this->application()->call([$collectChangedPackageJsons, 'handle']);

    $addedRepositoryIds = array_map(
        static function (mixed $collectPackageJson): Uuid {
            return Assert::isInstanceOf($collectPackageJson, CollectPackageJson::class)->repository->id;
        },
        $batchFake->added,
    );

    expect($addedRepositoryIds)
        ->toEqual([$repository->id]);
});

test('handle does not add collect package json when its version is the collected one', function (): void {
    $runId = Uuid::generate();
    $repository = Repository::factory()->create([
        'run_id' => $runId,
        'package_json_version' => fake()->sha1(),
    ]);
    PackageJson::factory()->create([
        'repository_id' => $repository->id,
        'version' => $repository->package_json_version,
    ]);

    $collectChangedPackageJsons = new CollectChangedPackageJsons($runId, fake()->slug());
    [$collectChangedPackageJsons, $batchFake] = $collectChangedPackageJsons->withFakeBatch();
    $this->application()->call([$collectChangedPackageJsons, 'handle']);

    expect($batchFake->added)
        ->toBeEmpty();
});

test('handle does not add collect package json for a repository without one', function (): void {
    $runId = Uuid::generate();
    Repository::factory()->create([
        'run_id' => $runId,
        'package_json_version' => null,
    ]);

    $collectChangedPackageJsons = new CollectChangedPackageJsons($runId, fake()->slug());
    [$collectChangedPackageJsons, $batchFake] = $collectChangedPackageJsons->withFakeBatch();
    $this->application()->call([$collectChangedPackageJsons, 'handle']);

    expect($batchFake->added)
        ->toBeEmpty();
});

test('handle ignores repositories of another run', function (): void {
    Repository::factory()->create([
        'run_id' => Uuid::generate(),
        'package_json_version' => fake()->sha1(),
    ]);

    $collectChangedPackageJsons = new CollectChangedPackageJsons(Uuid::generate(), fake()->slug());
    [$collectChangedPackageJsons, $batchFake] = $collectChangedPackageJsons->withFakeBatch();
    $this->application()->call([$collectChangedPackageJsons, 'handle']);

    expect($batchFake->added)
        ->toBeEmpty();
});

test('lock key is the source', function (): void {
    $source = fake()->slug();

    $collectChangedPackageJsons = new CollectChangedPackageJsons(Uuid::generate(), $source);
    $lockKey = $collectChangedPackageJsons->lockKey();

    expect($lockKey)
        ->toBe($source);
});
