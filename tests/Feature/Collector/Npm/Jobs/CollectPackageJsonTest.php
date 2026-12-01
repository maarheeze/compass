<?php

declare(strict_types=1);

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\Events\PackageJsonChanged;
use Maarheeze\Compass\Collector\Npm\Jobs\CollectPackageJson;
use Maarheeze\Compass\Collector\SourceConfig;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Tests\Fixtures\RecordingRepositoryFilesCollector;

test('handle asks the collector of the source for the package json at the stored version', function (): void {
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);
    $recordingRepositoryFilesCollector = new RecordingRepositoryFilesCollector(
        json_encode(['dependencies' => []], JSON_THROW_ON_ERROR),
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
        'package_json_version' => fake()->sha1(),
    ]);

    $collectPackageJson = new CollectPackageJson($repository);
    $this->application()->call([$collectPackageJson, 'handle']);

    expect($recordingRepositoryFilesCollector->requestedFiles)
        ->toBe([
            [
                'repositoryName' => $repository->name,
                'version' => $repository->package_json_version,
            ],
        ]);
});

test('handle stores the package json with its version', function (): void {
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);
    $recordingRepositoryFilesCollector = new RecordingRepositoryFilesCollector(
        json_encode(['dependencies' => []], JSON_THROW_ON_ERROR),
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
        'package_json_version' => fake()->sha1(),
    ]);

    $collectPackageJson = new CollectPackageJson($repository);
    $this->application()->call([$collectPackageJson, 'handle']);

    $this->assertDatabaseHas(PackageJson::class, [
        'repository_id' => $repository->id,
        'version' => $repository->package_json_version,
    ]);
});

test('handle removes the package json when the repository no longer has one', function (): void {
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
        'package_json_version' => null,
    ]);
    $packageJson = PackageJson::factory()->create(['repository_id' => $repository->id]);

    $collectPackageJson = new CollectPackageJson($repository);
    $this->application()->call([$collectPackageJson, 'handle']);

    $this->assertDatabaseMissing(PackageJson::class, ['id' => $packageJson->id]);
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
        'package_json_version' => null,
    ]);

    $collectPackageJson = new CollectPackageJson($repository);
    $this->application()->call([$collectPackageJson, 'handle']);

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
        'package_json_version' => null,
    ]);

    $collectPackageJson = new CollectPackageJson($repository);
    $this->application()->call([$collectPackageJson, 'handle']);

    $context = $this->application()->make(Context::class);
    expect($context->get('file'))
        ->toBe('package.json');
});

test('handle refuses a source without an npm files collector', function (): void {
    $key = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $key => [
            'driver' => fake()->slug(),
        ],
    ]);
    $repository = Repository::factory()->create(['source' => $key]);

    $collectPackageJson = new CollectPackageJson($repository);
    $this->application()->call([$collectPackageJson, 'handle']);
})->throws(InvalidArgumentException::class);

test('handle raises package json changed for the repository when its file is gone', function (): void {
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
        'package_json_version' => null,
    ]);

    $collectPackageJson = new CollectPackageJson($repository);
    $this->application()->call([$collectPackageJson, 'handle']);

    $eventFake->assertDispatched(PackageJsonChanged::class, static function (PackageJsonChanged $packageJsonChanged) use ($repository): bool {
        return $packageJsonChanged->repository->is($repository);
    });
});

test('lock key is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectPackageJson = new CollectPackageJson($repository);
    $lockKey = $collectPackageJson->lockKey();

    expect($lockKey)
        ->toBe($repository->id->toString());
});

test('skips subject is false', function (): void {
    $collectPackageJson = new CollectPackageJson(Repository::factory()->create());

    $skipsSubject = $collectPackageJson->skipsSubject();

    expect($skipsSubject)
        ->toBeFalse();
});

test('subject is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectPackageJson = new CollectPackageJson($repository);
    $subject = $collectPackageJson->subject();

    expect($subject)
        ->toBe($repository);
});
