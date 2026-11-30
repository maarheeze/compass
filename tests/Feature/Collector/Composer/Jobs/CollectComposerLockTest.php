<?php

declare(strict_types=1);

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\Composer\Jobs\CollectComposerLock;
use Maarheeze\Compass\Collector\Events\ComposerLockChanged;
use Maarheeze\Compass\Collector\SourceConfig;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Models\ComposerLock;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Tests\Fixtures\RecordingRepositoryFilesCollector;

test('handle asks the collector of the source for the composer lock at the stored version', function (): void {
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);
    $recordingRepositoryFilesCollector = new RecordingRepositoryFilesCollector(json_encode([
        'packages' => [],
        'packages-dev' => [],
        'platform' => [],
    ], JSON_THROW_ON_ERROR));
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
        'composer_lock_version' => fake()->sha1(),
    ]);

    $collectComposerLock = new CollectComposerLock($repository);
    $this->application()->call([$collectComposerLock, 'handle']);

    expect($recordingRepositoryFilesCollector->requestedFiles)
        ->toBe([
            [
                'repositoryName' => $repository->name,
                'version' => $repository->composer_lock_version,
            ],
        ]);
});

test('handle stores the composer lock with its version', function (): void {
    $phpConstraint = fake()->numerify('^#.#');
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);
    $recordingRepositoryFilesCollector = new RecordingRepositoryFilesCollector(json_encode([
        'packages' => [],
        'packages-dev' => [],
        'platform' => [
            'php' => $phpConstraint,
        ],
    ], JSON_THROW_ON_ERROR));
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
        'composer_lock_version' => fake()->sha1(),
    ]);

    $collectComposerLock = new CollectComposerLock($repository);
    $this->application()->call([$collectComposerLock, 'handle']);

    $this->assertDatabaseHas(ComposerLock::class, [
        'repository_id' => $repository->id,
        'version' => $repository->composer_lock_version,
        'php_constraint' => $phpConstraint,
    ]);
});

test('handle removes the composer lock when the repository no longer has one', function (): void {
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
        'composer_lock_version' => null,
    ]);
    $composerLock = ComposerLock::factory()->create(['repository_id' => $repository->id]);

    $collectComposerLock = new CollectComposerLock($repository);
    $this->application()->call([$collectComposerLock, 'handle']);

    $this->assertDatabaseMissing(ComposerLock::class, ['id' => $composerLock->id]);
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
        'composer_lock_version' => null,
    ]);

    $collectComposerLock = new CollectComposerLock($repository);
    $this->application()->call([$collectComposerLock, 'handle']);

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
        'composer_lock_version' => null,
    ]);

    $collectComposerLock = new CollectComposerLock($repository);
    $this->application()->call([$collectComposerLock, 'handle']);

    $context = $this->application()->make(Context::class);
    expect($context->get('file'))
        ->toBe('composer.lock');
});

test('handle refuses a source without a composer files collector', function (): void {
    $key = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $key => [
            'driver' => fake()->slug(),
        ],
    ]);
    $repository = Repository::factory()->create(['source' => $key]);

    $collectComposerLock = new CollectComposerLock($repository);
    $this->application()->call([$collectComposerLock, 'handle']);
})->throws(InvalidArgumentException::class);

test('handle raises composer lock changed for the repository when its file is gone', function (): void {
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
        'composer_lock_version' => null,
    ]);

    $collectComposerLock = new CollectComposerLock($repository);
    $this->application()->call([$collectComposerLock, 'handle']);

    $eventFake->assertDispatched(ComposerLockChanged::class, static function (ComposerLockChanged $composerLockChanged) use ($repository): bool {
        return $composerLockChanged->repository->is($repository);
    });
});

test('lock key is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectComposerLock = new CollectComposerLock($repository);
    $lockKey = $collectComposerLock->lockKey();

    expect($lockKey)
        ->toBe($repository->id->toString());
});

test('skips subject is false', function (): void {
    $collectComposerLock = new CollectComposerLock(Repository::factory()->create());

    $skipsSubject = $collectComposerLock->skipsSubject();

    expect($skipsSubject)
        ->toBeFalse();
});

test('subject is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectComposerLock = new CollectComposerLock($repository);
    $subject = $collectComposerLock->subject();

    expect($subject)
        ->toBe($repository);
});
