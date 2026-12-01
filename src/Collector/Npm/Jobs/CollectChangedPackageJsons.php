<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Npm\Jobs;

use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

class CollectChangedPackageJsons implements LockedJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;

    public function __construct(
        private readonly Uuid $runId,
        private readonly string $source,
    ) {
    }

    public function handle(CollectorLogger $collectorLogger): void
    {
        $batch = Assert::isInstanceOf($this->batch(), Batch::class);
        $repositoryWithPackageJsonOutOfDateChunks = Repository::query()
            ->returnedByRun($this->runId)
            ->packageJsonOutOfDate()
            ->lazyById()
            ->chunk(100);

        foreach ($repositoryWithPackageJsonOutOfDateChunks as $repositoriesWithPackageJsonOutOfDate) {
            $collectPackageJsonJobs = [];

            foreach ($repositoriesWithPackageJsonOutOfDate as $repository) {
                $collectPackageJsonJobs[] = new CollectPackageJson($repository);

                $collectorLogger->debug('Package json collection queued', ['repository' => $repository->name]);
            }

            $batch->add($collectPackageJsonJobs);
        }
    }

    public function lockKey(): string
    {
        return $this->source;
    }
}
