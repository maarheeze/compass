<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\ScheduleFrequency;
use Maarheeze\Compass\Collector\WorkflowRuns\Jobs\CollectWorkflowRuns;
use Maarheeze\Compass\Collector\WorkflowRuns\Jobs\CollectWorkflowRunsOfRepositories;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('handle adds the collection of the workflow runs of a collected repository of the source to its batch', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'schedule' => [CollectorType::WORKFLOW_RUNS->value => fake()->randomElement(ScheduleFrequency::cases())],
        ],
    ]);
    $repository = Repository::factory()->create(['source' => $source, 'missing_at' => null]);
    Repository::factory()->create(['source' => $source, 'missing_at' => fake()->dateTime()]);
    Repository::factory()->create(['source' => fake()->unique()->slug(), 'missing_at' => null]);

    [$collectWorkflowRunsOfRepositories, $batchFake] = new CollectWorkflowRunsOfRepositories($source)->withFakeBatch();
    $this->app->call([$collectWorkflowRunsOfRepositories, 'handle']);

    $addedRepositoryIds = array_map(
        static function (CollectWorkflowRuns $collectWorkflowRuns): string {
            return $collectWorkflowRuns->repository->id->toString();
        },
        $batchFake->added,
    );

    expect($addedRepositoryIds)
        ->toBe([$repository->id->toString()]);
});

test('handle starts the window an interval of the schedule and an hour ago', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->app->instance(ClockInterface::class, new MockClock($now));
    $scheduleFrequency = fake()->randomElement(ScheduleFrequency::cases());
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'schedule' => [CollectorType::WORKFLOW_RUNS->value => $scheduleFrequency],
        ],
    ]);
    Repository::factory()->create(['source' => $source, 'missing_at' => null]);

    [$collectWorkflowRunsOfRepositories, $batchFake] = new CollectWorkflowRunsOfRepositories($source)->withFakeBatch();
    $this->app->call([$collectWorkflowRunsOfRepositories, 'handle']);

    expect($batchFake->added[0]->since->getTimestamp())
        ->toBe($now->subMinutes($scheduleFrequency->minutes() + 60)->getTimestamp());
});

test('lock key is the source', function (): void {
    $source = fake()->slug();

    $collectWorkflowRunsOfRepositories = new CollectWorkflowRunsOfRepositories($source);

    expect($collectWorkflowRunsOfRepositories->lockKey())
        ->toBe($source);
});
