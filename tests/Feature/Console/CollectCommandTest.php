<?php

declare(strict_types=1);

use Illuminate\Bus\PendingBatch;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Illuminate\Testing\PendingCommand;
use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\Issues\Jobs\CollectIssues;
use Maarheeze\Compass\Collector\QueuePriority;
use Maarheeze\Compass\Collector\Runs\FinishRun;
use Maarheeze\Compass\Collector\ScheduleFrequency;
use Maarheeze\Compass\Console\CollectCommand;
use Maarheeze\Compass\Models\Run;
use Webmozart\Assert\Assert;

test('handle starts a run of the collector of the source', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $source = fake()->slug();
    $collectorType = Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class);
    $this->setConfiguration('compass.sources', [
        $source => ['driver' => fake()->slug(), 'schedule' => [$collectorType->value => Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class)]],
    ]);

    $pendingCommand = Assert::isInstanceOf($this->artisan(CollectCommand::class, [
        'source' => $source,
        'collector' => $collectorType->value,
    ]), PendingCommand::class);
    $pendingCommand->run();

    $this->assertDatabaseHas(Run::class, [
        'source' => $source,
        'collector' => $collectorType,
    ]);
});

test('handle runs the job of the collector type', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);

    $pendingCommand = Assert::isInstanceOf($this->artisan(CollectCommand::class, [
        'source' => fake()->slug(),
        'collector' => CollectorType::ISSUES->value,
    ]), PendingCommand::class);
    $pendingCommand->run();

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch): bool {
            return $pendingBatch->jobs->sole() instanceof CollectIssues;
        }),
        FinishRun::class,
    ]);
});

test('handle puts the run on the queue of the given priority', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $highQueue = fake()->slug();
    $this->setConfiguration('compass.high_queue', $highQueue);
    $source = fake()->slug();
    $collectorType = Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class);
    $this->setConfiguration('compass.sources', [
        $source => ['driver' => fake()->slug(), 'schedule' => [$collectorType->value => Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class)]],
    ]);

    $pendingCommand = Assert::isInstanceOf($this->artisan(CollectCommand::class, [
        'source' => $source,
        'collector' => $collectorType->value,
        '--priority' => QueuePriority::HIGH->value,
    ]), PendingCommand::class);
    $pendingCommand->run();

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch) use ($highQueue): bool {
            return $pendingBatch->queue() === $highQueue;
        }),
        FinishRun::class,
    ]);
});

test('handle puts the run on the queue of the scheduled priority of the collector without a priority', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $lowQueue = fake()->unique()->slug();
    $this->setConfiguration('compass.high_queue', fake()->unique()->slug());
    $this->setConfiguration('compass.low_queue', $lowQueue);

    $pendingCommand = Assert::isInstanceOf($this->artisan(CollectCommand::class, [
        'source' => fake()->slug(),
        'collector' => CollectorType::REPOSITORIES->value,
    ]), PendingCommand::class);
    $pendingCommand->run();

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch) use ($lowQueue): bool {
            return $pendingBatch->queue() === $lowQueue;
        }),
        FinishRun::class,
    ]);
});

test('handle refuses a priority that does not exist', function (): void {
    $pendingCommand = Assert::isInstanceOf($this->artisan(CollectCommand::class, [
        'source' => fake()->slug(),
        'collector' => Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class)->value,
        '--priority' => fake()->slug(),
    ]), PendingCommand::class);

    $pendingCommand->assertFailed();
});

test('handle starts no run for a priority that does not exist', function (): void {
    $pendingCommand = Assert::isInstanceOf($this->artisan(CollectCommand::class, [
        'source' => fake()->slug(),
        'collector' => Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class)->value,
        '--priority' => fake()->slug(),
    ]), PendingCommand::class);
    $pendingCommand->run();

    $this->assertDatabaseEmpty(Run::class);
});

test('handle refuses a collector that does not exist', function (): void {
    $pendingCommand = Assert::isInstanceOf($this->artisan(CollectCommand::class, [
        'source' => fake()->slug(),
        'collector' => fake()->slug(),
    ]), PendingCommand::class);

    $pendingCommand->assertFailed();
});

test('handle starts no run for a collector that does not exist', function (): void {
    $pendingCommand = Assert::isInstanceOf($this->artisan(CollectCommand::class, [
        'source' => fake()->slug(),
        'collector' => fake()->slug(),
    ]), PendingCommand::class);
    $pendingCommand->run();

    $this->assertDatabaseEmpty(Run::class);
});

test('handle refuses a collector that requires a schedule the source does not give it', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => fake()->slug(), 'schedule' => []]]);

    $pendingCommand = Assert::isInstanceOf($this->artisan(CollectCommand::class, [
        'source' => $source,
        'collector' => CollectorType::WORKFLOW_RUNS->value,
    ]), PendingCommand::class);

    $pendingCommand->assertFailed();
});

test('handle starts no run for a collector that requires a schedule the source does not give it', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => fake()->slug(), 'schedule' => []]]);

    $pendingCommand = Assert::isInstanceOf($this->artisan(CollectCommand::class, [
        'source' => $source,
        'collector' => CollectorType::WORKFLOW_RUNS->value,
    ]), PendingCommand::class);
    $pendingCommand->run();

    $this->assertDatabaseEmpty(Run::class);
});
