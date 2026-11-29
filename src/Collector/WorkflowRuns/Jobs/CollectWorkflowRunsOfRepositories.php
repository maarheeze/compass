<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\WorkflowRuns\Jobs;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\SourceConfigs;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Collector\WorkflowRuns\WorkflowRunsCollector;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;
use Webmozart\Assert\Assert;

class CollectWorkflowRunsOfRepositories implements LockedJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;

    private const int WINDOW_MARGIN_MINUTES = 60;

    public function __construct(
        private readonly string $source,
    ) {
    }

    public function handle(
        ClockInterface $clock,
        CollectorLogger $collectorLogger,
        SourceConfigs $sourceConfigs,
        SourceDrivers $sourceDrivers,
    ): void {
        $sourceDrivers->collector($this->source, WorkflowRunsCollector::class);

        $since = $this->windowStart($clock, $sourceConfigs);
        $batch = Assert::isInstanceOf($this->batch(), Batch::class);
        $collectedRepositoryChunks = Repository::query()
            ->ofSource($this->source)
            ->collected()
            ->lazyById()
            ->chunk(100);

        foreach ($collectedRepositoryChunks as $collectedRepositories) {
            $collectWorkflowRunsJobs = [];

            foreach ($collectedRepositories as $collectedRepository) {
                $collectWorkflowRunsJobs[] = new CollectWorkflowRuns($collectedRepository, $since);

                $collectorLogger->debug('Workflow runs collection queued', ['repository' => $collectedRepository->name]);
            }

            $batch->add($collectWorkflowRunsJobs);
        }
    }

    public function lockKey(): string
    {
        return $this->source;
    }

    private function windowStart(ClockInterface $clock, SourceConfigs $sourceConfigs): CarbonImmutable
    {
        $schedule = $sourceConfigs
            ->get($this->source)
            ->schedule();
        Assert::keyExists($schedule, CollectorType::WORKFLOW_RUNS->value);

        return CarbonImmutable::instance($clock->now())
            ->subMinutes($schedule[CollectorType::WORKFLOW_RUNS->value]->minutes() + self::WINDOW_MARGIN_MINUTES);
    }
}
