<?php

declare(strict_types=1);

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\Dependabot\Jobs\CollectDependabotYml;
use Maarheeze\Compass\Collector\Events\DependabotYmlChanged;
use Maarheeze\Compass\Collector\SourceConfig;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Tests\Fixtures\RecordingRepositoryFilesCollector;
use Symfony\Component\Yaml\Yaml;

test('handle asks the collector of the source for the dependabot yml at the stored version', function (): void {
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);
    $recordingRepositoryFilesCollector = new RecordingRepositoryFilesCollector(Yaml::dump(['version' => 2]));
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
        'dependabot_yml_version' => fake()->sha1(),
    ]);

    $collectDependabotYml = new CollectDependabotYml($repository);
    $this->application()->call([$collectDependabotYml, 'handle']);

    expect($recordingRepositoryFilesCollector->requestedFiles)
        ->toBe([
            [
                'repositoryName' => $repository->name,
                'version' => $repository->dependabot_yml_version,
            ],
        ]);
});

test('handle stores the update entries of the dependabot yml with its version', function (): void {
    $packageEcosystem = fake()->randomElement(['composer', 'docker', 'github-actions', 'npm']);
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);
    $recordingRepositoryFilesCollector = new RecordingRepositoryFilesCollector(Yaml::dump([
        'version' => 2,
        'updates' => [
            [
                'package-ecosystem' => $packageEcosystem,
                'directory' => '/',
            ],
        ],
    ]));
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
        'dependabot_yml_version' => fake()->sha1(),
    ]);

    $collectDependabotYml = new CollectDependabotYml($repository);
    $this->application()->call([$collectDependabotYml, 'handle']);

    $this->assertDatabaseHas(DependabotYml::class, [
        'repository_id' => $repository->id,
        'version' => $repository->dependabot_yml_version,
        'update_entries' => json_encode([
            [
                'package-ecosystem' => $packageEcosystem,
                'directory' => '/',
            ],
        ], JSON_THROW_ON_ERROR),
        'is_readable' => true,
    ]);
});

test('handle stores a dependabot yml that is not valid yaml as unreadable with its version', function (): void {
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);
    $recordingRepositoryFilesCollector = new RecordingRepositoryFilesCollector('updates: [');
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
        'dependabot_yml_version' => fake()->sha1(),
    ]);

    $collectDependabotYml = new CollectDependabotYml($repository);
    $this->application()->call([$collectDependabotYml, 'handle']);

    $this->assertDatabaseHas(DependabotYml::class, [
        'repository_id' => $repository->id,
        'version' => $repository->dependabot_yml_version,
        'update_entries' => '[]',
        'is_readable' => false,
    ]);
});

test('handle raises dependabot yml changed for the repository when its file is not valid yaml', function (): void {
    $source = fake()->slug();
    $driverName = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => $driverName,
        ],
    ]);
    $recordingRepositoryFilesCollector = new RecordingRepositoryFilesCollector('updates: [');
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
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);
    $repository = Repository::factory()->create([
        'source' => $source,
        'dependabot_yml_version' => fake()->sha1(),
    ]);

    $collectDependabotYml = new CollectDependabotYml($repository);
    $this->application()->call([$collectDependabotYml, 'handle']);

    $eventFake->assertDispatched(DependabotYmlChanged::class, static function (DependabotYmlChanged $dependabotYmlChanged) use ($repository): bool {
        return $dependabotYmlChanged->repository->is($repository);
    });
});

test('handle removes the dependabot yml when the repository no longer has one', function (): void {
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
        'dependabot_yml_version' => null,
    ]);
    $dependabotYml = DependabotYml::factory()->create(['repository_id' => $repository->id]);

    $collectDependabotYml = new CollectDependabotYml($repository);
    $this->application()->call([$collectDependabotYml, 'handle']);

    $this->assertDatabaseMissing(DependabotYml::class, ['id' => $dependabotYml->id]);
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
        'dependabot_yml_version' => null,
    ]);

    $collectDependabotYml = new CollectDependabotYml($repository);
    $this->application()->call([$collectDependabotYml, 'handle']);

    $context = $this->application()->make(Context::class);
    expect($context->get('repository'))
        ->toBe($repository->name);
});

test('handle refuses a source without a Dependabot files collector', function (): void {
    $key = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $key => [
            'driver' => fake()->slug(),
        ],
    ]);
    $repository = Repository::factory()->create(['source' => $key]);

    $collectDependabotYml = new CollectDependabotYml($repository);
    $this->application()->call([$collectDependabotYml, 'handle']);
})->throws(InvalidArgumentException::class);

test('handle raises dependabot yml changed for the repository when its file is gone', function (): void {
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
        'dependabot_yml_version' => null,
    ]);

    $collectDependabotYml = new CollectDependabotYml($repository);
    $this->application()->call([$collectDependabotYml, 'handle']);

    $eventFake->assertDispatched(DependabotYmlChanged::class, static function (DependabotYmlChanged $dependabotYmlChanged) use ($repository): bool {
        return $dependabotYmlChanged->repository->is($repository);
    });
});

test('lock key is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectDependabotYml = new CollectDependabotYml($repository);
    $lockKey = $collectDependabotYml->lockKey();

    expect($lockKey)
        ->toBe($repository->id->toString());
});

test('skips subject is false', function (): void {
    $collectDependabotYml = new CollectDependabotYml(Repository::factory()->create());

    $skipsSubject = $collectDependabotYml->skipsSubject();

    expect($skipsSubject)
        ->toBeFalse();
});

test('subject is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectDependabotYml = new CollectDependabotYml($repository);
    $subject = $collectDependabotYml->subject();

    expect($subject)
        ->toBe($repository);
});
