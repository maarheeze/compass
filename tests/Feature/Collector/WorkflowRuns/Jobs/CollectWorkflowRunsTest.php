<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\Events\WorkflowRunsFailed;
use Maarheeze\Compass\Collector\WorkflowRuns\Jobs\CollectWorkflowRuns;
use Maarheeze\Compass\Models\Repository;

test('handle raises the failed workflow runs of the repository', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repository = Repository::factory()->create(['source' => $source]);
    $url = fake()->url();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response([
            'total_count' => 1,
            'workflow_runs' => [
                [
                    'path' => sprintf('.github/workflows/%s.yml', fake()->slug()),
                    'conclusion' => 'failure',
                    'created_at' => CarbonImmutable::parse(fake()->iso8601())->toIso8601ZuluString(),
                    'html_url' => $url,
                ],
            ],
        ]),
        ]);
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);

    $collectWorkflowRuns = new CollectWorkflowRuns($repository, CarbonImmutable::parse(fake()->iso8601()));
    $this->application()->call([$collectWorkflowRuns, 'handle']);

    $eventFake->assertDispatched(
        WorkflowRunsFailed::class,
        static function (WorkflowRunsFailed $workflowRunsFailed) use ($repository, $url): bool {
            return $workflowRunsFailed->repository->is($repository)
                && $workflowRunsFailed->failedWorkflowRuns
                ->pluck('url')
                ->unique()
                ->all() === [$url];
        },
    );
});

test('handle raises nothing without failed workflow runs', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repository = Repository::factory()->create(['source' => $source]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(['total_count' => 0, 'workflow_runs' => []])]);
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);

    $collectWorkflowRuns = new CollectWorkflowRuns($repository, CarbonImmutable::parse(fake()->iso8601()));
    $this->application()->call([$collectWorkflowRuns, 'handle']);

    $eventFake->assertNotDispatched(WorkflowRunsFailed::class);
});

test('subject is the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectWorkflowRuns = new CollectWorkflowRuns($repository, CarbonImmutable::parse(fake()->iso8601()));

    expect($collectWorkflowRuns->subject())
        ->toBe($repository);
});

test('lock key is the id of the repository', function (): void {
    $repository = Repository::factory()->create();

    $collectWorkflowRuns = new CollectWorkflowRuns($repository, CarbonImmutable::parse(fake()->iso8601()));

    expect($collectWorkflowRuns->lockKey())
        ->toBe($repository->id->toString());
});

test('skips subject is false, since only collected repositories are queued', function (): void {
    $collectWorkflowRuns = new CollectWorkflowRuns(Repository::factory()->create(), CarbonImmutable::parse(fake()->iso8601()));

    expect($collectWorkflowRuns->skipsSubject())
        ->toBeFalse();
});
