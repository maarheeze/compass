<?php

declare(strict_types=1);

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\Events\PackageLockChanged;
use Maarheeze\Compass\Collector\Npm\Jobs\CollectPackageLock;
use Maarheeze\Compass\Collector\SourceConfig;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Models\PackageLock;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Tests\Fixtures\RecordingRepositoryFilesCollector;

test('handle asks the collector of the source for the package lock at the stored version', function (): void {
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);
    $recordingRepositoryFilesCollector = new RecordingRepositoryFilesCollector(
        json_encode(['lockfileVersion' => 3, 'packages' => []], JSON_THROW_ON_ERROR),
    );
    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->extend(
        $driverName,
        static function (
            Container $container,
            SourceConfig $sourceConfig,
        ) use ($recordingRepositoryFilesCollector): RecordingRepositoryFilesCollector {
            return $recordingRepositoryFilesCollector;
        },
    );
    $repository = Repository::factory()->create([
        'source' => $source,
        'package_lock_version' => fake()->sha1(),
    ]);

    $collectPackageLock = new CollectPackageLock($repository);
    $this->application()->call([$collectPackageLock, 'handle']);

    expect($recordingRepositoryFilesCollector->requestedFiles)
        ->toBe([
            [
                'repositoryName' => $repository->name,
                'version' => $repository->package_lock_version,
            ],
        ]);
});

test('handle stores the package lock with its version', function (): void {
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);
    $recordingRepositoryFilesCollector = new RecordingRepositoryFilesCollector(
        json_encode(['lockfileVersion' => 3, 'packages' => []], JSON_THROW_ON_ERROR),
    );
    $sourceDrivers = $this->application()->make(SourceDrivers::class);
    $sourceDrivers->extend(
        $driverName,
        static function (
            Container $container,
            SourceConfig $sourceConfig,
        ) use ($recordingRepositoryFilesCollector): RecordingRepositoryFilesCollector {
            return $recordingRepositoryFilesCollector;
        },
    );
    $repository = Repository::factory()->create([
        'source' => $source,
        'package_lock_version' => fake()->sha1(),
    ]);

    $collectPackageLock = new CollectPackageLock($repository);
    $this->application()->call([$collectPackageLock, 'handle']);

    $this->assertDatabaseHas(PackageLock::class, [
        'repository_id' => $repository->id,
        'version' => $repository->package_lock_version,
    ]);
});

test('handle removes the package lock when the repository no longer has one', function (): void {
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
        'package_lock_version' => null,
    ]);
    $packageLock = PackageLock::factory()->create(['repository_id' => $repository->id]);

    $collectPackageLock = new CollectPackageLock($repository);
    $this->application()->call([$collectPackageLock, 'handle']);

    $this->assertDatabaseMissing(PackageLock::class, ['id' => $packageLock->id]);
});

test('handle adds the repository to the log context', function (): void {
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
        'package_lock_version' => null,
    ]);

    $collectPackageLock = new CollectPackageLock($repository);
    $this->application()->call([$collectPackageLock, 'handle']);

    $context = $this->application()->make(Context::class);
    expect($context->get('repository'))
        ->toBe($repository->name);
});

test('handle adds the file to the log context', function (): void {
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
        'package_lock_version' => null,
    ]);

    $collectPackageLock = new CollectPackageLock($repository);
    $this->application()->call([$collectPackageLock, 'handle']);

    $context = $this->application()->make(Context::class);
    expect($context->get('file'))
        ->toBe('package-lock.json');
});

test('handle refuses a source without an npm files collector', function (): void {
    $key = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $key => [
            'driver' => fake()->slug(),
        ],
    ]);
    $repository = Repository::factory()->create(['source' => $key]);

    $collectPackageLock = new CollectPackageLock($repository);
    $this->application()->call([$collectPackageLock, 'handle']);
})->throws(InvalidArgumentException::class);

test('handle raises package lock changed for the repository when its file is gone', function (): void {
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
    $repository = Repository::factory()->create([
        'source' => $source,
        'package_lock_version' => null,
    ]);

    $collectPackageLock = new CollectPackageLock($repository);
    $this->application()->call([$collectPackageLock, 'handle']);

    $eventFake->assertDispatched(PackageLockChanged::class, static function (PackageLockChanged $packageLockChanged) use ($repository): bool {
        return $packageLockChanged->repository->is($repository);
    });
});

test('lock key is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectPackageLock = new CollectPackageLock($repository);
    $lockKey = $collectPackageLock->lockKey();

    expect($lockKey)
        ->toBe($repository->id->toString());
});

test('skips subject is false', function (): void {
    $collectPackageLock = new CollectPackageLock(Repository::factory()->create());

    $skipsSubject = $collectPackageLock->skipsSubject();

    expect($skipsSubject)
        ->toBeFalse();
});

test('subject is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectPackageLock = new CollectPackageLock($repository);
    $subject = $collectPackageLock->subject();

    expect($subject)
        ->toBe($repository);
});
