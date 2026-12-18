<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Queue\Failed\DatabaseUuidFailedJobProvider;
use Illuminate\Queue\Failed\FileFailedJobProvider;
use Illuminate\Queue\Failed\NullFailedJobProvider;
use Illuminate\Support\Testing\Fakes\QueueFake;
use Maarheeze\Compass\Alerts\Listeners\SendAlertNotifications;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Queue\FailedJob;
use Maarheeze\Compass\Queue\FailedJobs;
use Webmozart\Assert\Assert;

test('all lists a failed job of compass', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = Assert::string($fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    ));

    $failedJobs = $this->application()->make(FailedJobs::class);
    $compassFailedJobs = $failedJobs->all();

    expect($compassFailedJobs->sole()->id)
        ->toBe($failedJobId);
});

test('all lists a failed job that laravel wrapped around a class of compass', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => SendAlertNotifications::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );

    $failedJobs = $this->application()->make(FailedJobs::class);
    $compassFailedJobs = $failedJobs->all();

    expect($compassFailedJobs->sole()->className)
        ->toBe(SendAlertNotifications::class);
});

test('all leaves out a failed job of the host', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => sprintf('App\\Jobs\\%s', ucfirst(fake()->word()))], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );

    $failedJobs = $this->application()->make(FailedJobs::class);

    expect($failedJobs->all())
        ->toBeEmpty();
});

test('all takes the error of a failed job from the first line of its exception', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $exception = new RuntimeException(fake()->sentence());
    $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        $exception,
    );

    $failedJobs = $this->application()->make(FailedJobs::class);
    $compassFailedJobs = $failedJobs->all();

    expect($compassFailedJobs->sole()->error)
        ->toBe(sprintf(
            '%s: %s in %s:%d',
            RuntimeException::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
        ));
});

test('all takes the stack trace of a failed job from the rest of its exception', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $exception = new RuntimeException(fake()->sentence());
    $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        $exception,
    );

    $failedJobs = $this->application()->make(FailedJobs::class);
    $compassFailedJobs = $failedJobs->all();

    expect($compassFailedJobs->sole()->stackTrace)
        ->toBe(sprintf("Stack trace:\n%s", $exception->getTraceAsString()));
});

test('find returns the failed job of compass with the id', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = Assert::string($fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    ));

    $failedJobs = $this->application()->make(FailedJobs::class);
    $foundFailedJob = $failedJobs->find($failedJobId);

    expect($foundFailedJob?->id)
        ->toBe($failedJobId);
});

test('find returns null for a failed job of the host', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = Assert::string($fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => sprintf('App\\Jobs\\%s', ucfirst(fake()->word()))], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    ));

    $failedJobs = $this->application()->make(FailedJobs::class);

    expect($failedJobs->find($failedJobId))
        ->toBeNull();
});

test('find returns null for an id no failed job has', function (): void {
    $this->application()->instance('queue.failer', new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid())));

    $failedJobs = $this->application()->make(FailedJobs::class);

    expect($failedJobs->find(fake()->uuid()))
        ->toBeNull();
});

test('delete removes the failed job from the store', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $failedJobId = Assert::string($fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    ));

    $failedJobs = $this->application()->make(FailedJobs::class);
    $failedJobs->delete(Assert::isInstanceOf($failedJobs->find($failedJobId), FailedJob::class));

    expect($fileFailedJobProvider->find($failedJobId))
        ->toBeNull();
});

test('retry pushes the failed job back onto its queue', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $queueFake = new QueueFake($this->application());
    $this->application()->instance('queue', $queueFake);
    $queueName = fake()->word();
    $failedJobId = Assert::string($fileFailedJobProvider->log(
        fake()->word(),
        $queueName,
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    ));

    $failedJobs = $this->application()->make(FailedJobs::class);
    $failedJobs->retry(Assert::isInstanceOf($failedJobs->find($failedJobId), FailedJob::class));

    expect($queueFake->pushedRaw()->sole()['queue'])
        ->toBe($queueName);
});

test('retry removes the failed job from the store', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $this->application()->instance('queue', new QueueFake($this->application()));
    $failedJobId = Assert::string($fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    ));

    $failedJobs = $this->application()->make(FailedJobs::class);
    $failedJobs->retry(Assert::isInstanceOf($failedJobs->find($failedJobId), FailedJob::class));

    expect($fileFailedJobProvider->find($failedJobId))
        ->toBeNull();
});

test('all leaves out a failed job whose payload names no class', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid()], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );

    $failedJobs = $this->application()->make(FailedJobs::class);

    expect($failedJobs->all())
        ->toBeEmpty();
});

test('all takes the id of a failed job that the store numbers', function (): void {
    $failedJobId = fake()->numberBetween(1, 1000);
    $this->application()->instance('queue.failer', new class ($failedJobId) extends NullFailedJobProvider {
        public function __construct(
            private readonly int $failedJobId,
        ) {
        }

        /**
         * @return list<object>
         */
        public function all(): array
        {
            return [
                (object) [
                    'id' => $this->failedJobId,
                    'payload' => json_encode(['displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
                    'exception' => fake()->sentence(),
                    'failed_at' => fake()->iso8601(),
                ],
            ];
        }
    });

    $failedJobs = $this->application()->make(FailedJobs::class);
    $compassFailedJobs = $failedJobs->all();

    expect($compassFailedJobs->sole()->id)
        ->toBe((string) $failedJobId);
});

test('all takes when a failed job failed from a store that hands over a date', function (): void {
    $failedAt = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance('queue.failer', new class ($failedAt) extends NullFailedJobProvider {
        public function __construct(
            private readonly CarbonImmutable $failedAt,
        ) {
        }

        /**
         * @return list<object>
         */
        public function all(): array
        {
            return [
                (object) [
                    'id' => fake()->uuid(),
                    'payload' => json_encode(['displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
                    'exception' => fake()->sentence(),
                    'failed_at' => $this->failedAt,
                ],
            ];
        }
    });

    $failedJobs = $this->application()->make(FailedJobs::class);
    $compassFailedJobs = $failedJobs->all();

    expect($compassFailedJobs->sole()->failedAt->getTimestamp())
        ->toBe($failedAt->getTimestamp());
});

test('count counts the failed jobs of compass kept in the database', function (): void {
    $this->loadLaravelMigrations();
    $databaseUuidFailedJobProvider = new DatabaseUuidFailedJobProvider(
        $this->application()->make(ConnectionResolverInterface::class),
        $this->application()
            ->make(ConnectionResolverInterface::class)
            ->getDefaultConnection(),
        'failed_jobs',
    );
    $this->application()->instance('queue.failer', $databaseUuidFailedJobProvider);
    $failedJobCount = fake()->numberBetween(1, 5);

    for ($failedJobNumber = 0; $failedJobNumber < $failedJobCount; $failedJobNumber++) {
        $databaseUuidFailedJobProvider->log(
            fake()->word(),
            fake()->word(),
            json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
            new RuntimeException(fake()->sentence()),
        );
    }

    $failedJobs = $this->application()->make(FailedJobs::class);
    $compassFailedJobCount = $failedJobs->count();

    expect($compassFailedJobCount)
        ->toBe($failedJobCount);
});

test('count leaves out a failed job of the host kept in the database', function (): void {
    $this->loadLaravelMigrations();
    $databaseUuidFailedJobProvider = new DatabaseUuidFailedJobProvider(
        $this->application()->make(ConnectionResolverInterface::class),
        $this->application()
            ->make(ConnectionResolverInterface::class)
            ->getDefaultConnection(),
        'failed_jobs',
    );
    $this->application()->instance('queue.failer', $databaseUuidFailedJobProvider);
    $databaseUuidFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => sprintf('App\\Jobs\\%s', ucfirst(fake()->word()))], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );

    $failedJobs = $this->application()->make(FailedJobs::class);
    $compassFailedJobCount = $failedJobs->count();

    expect($compassFailedJobCount)
        ->toBe(0);
});

test('is countable for failed jobs kept in the database', function (): void {
    $this->application()->instance('queue.failer', new DatabaseUuidFailedJobProvider(
        $this->application()->make(ConnectionResolverInterface::class),
        $this->application()
            ->make(ConnectionResolverInterface::class)
            ->getDefaultConnection(),
        'failed_jobs',
    ));

    $failedJobs = $this->application()->make(FailedJobs::class);
    $isCountable = $failedJobs->isCountable();

    expect($isCountable)
        ->toBeTrue();
});

test('is not countable for failed jobs kept in a file', function (): void {
    $this->application()->instance('queue.failer', new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid())));

    $failedJobs = $this->application()->make(FailedJobs::class);
    $isCountable = $failedJobs->isCountable();

    expect($isCountable)
        ->toBeFalse();
});
