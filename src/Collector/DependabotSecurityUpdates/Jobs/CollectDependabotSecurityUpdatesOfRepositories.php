<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityUpdates\Jobs;

use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesCollector;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

class CollectDependabotSecurityUpdatesOfRepositories implements LockedJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;

    public function __construct(
        private readonly string $source,
    ) {
    }

    public function handle(
        CollectorLogger $collectorLogger,
        SourceDrivers $sourceDrivers,
    ): void {
        $sourceDrivers->collector($this->source, DependabotSecurityUpdatesCollector::class);

        $batch = Assert::isInstanceOf($this->batch(), Batch::class);
        $collectedRepositoryChunks = Repository::query()
            ->ofSource($this->source)
            ->collected()
            ->lazyById()
            ->chunk(100);

        foreach ($collectedRepositoryChunks as $collectedRepositories) {
            $collectDependabotSecurityUpdatesJobs = [];

            foreach ($collectedRepositories as $collectedRepository) {
                $collectDependabotSecurityUpdatesJobs[] = new CollectDependabotSecurityUpdates($collectedRepository);

                $collectorLogger->debug('Dependabot security updates collection queued', [
                    'repository' => $collectedRepository->name,
                ]);
            }

            $batch->add($collectDependabotSecurityUpdatesJobs);
        }
    }

    public function lockKey(): string
    {
        return $this->source;
    }
}
