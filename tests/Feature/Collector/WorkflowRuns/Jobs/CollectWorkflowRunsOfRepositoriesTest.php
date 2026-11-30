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
use Webmozart\Assert\Assert;

test('handle adds the collection of the workflow runs of a collected repository of the source to its batch', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'schedule' => [CollectorType::WORKFLOW_RUNS->value => Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class)],
        ],
    ]);
    $repository = Repository::factory()->create(['source' => $source, 'missing_at' => null]);
    Repository::factory()->create(['source' => $source, 'missing_at' => fake()->dateTime()]);
    Repository::factory()->create(['source' => fake()->unique()->slug(), 'missing_at' => null]);

    [$collectWorkflowRunsOfRepositories, $batchFake] = new CollectWorkflowRunsOfRepositories($source)->withFakeBatch();
    $this->application()->call([$collectWorkflowRunsOfRepositories, 'handle']);

    $addedRepositoryIds = array_map(
        static function (mixed $collectWorkflowRuns): string {
            return Assert::isInstanceOf($collectWorkflowRuns, CollectWorkflowRuns::class)->repository->id->toString();
        },
        $batchFake->added,
    );

    expect($addedRepositoryIds)
        ->toBe([$repository->id->toString()]);
});

test('handle starts the window an interval of the schedule and an hour ago', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $scheduleFrequency = Assert::isInstanceOf(fake()->randomElement(ScheduleFrequency::cases()), ScheduleFrequency::class);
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
    $this->application()->call([$collectWorkflowRunsOfRepositories, 'handle']);

    expect(Assert::isInstanceOf($batchFake->added[0], CollectWorkflowRuns::class)->since->getTimestamp())
        ->toBe($now->subMinutes($scheduleFrequency->minutes() + 60)->getTimestamp());
});

test('lock key is the source', function (): void {
    $source = fake()->slug();

    $collectWorkflowRunsOfRepositories = new CollectWorkflowRunsOfRepositories($source);

    expect($collectWorkflowRunsOfRepositories->lockKey())
        ->toBe($source);
});
