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

class CollectChangedPackageLocks implements LockedJob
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
        $repositoryWithPackageLockOutOfDateChunks = Repository::query()
            ->returnedByRun($this->runId)
            ->packageLockOutOfDate()
            ->lazyById()
            ->chunk(100);

        foreach ($repositoryWithPackageLockOutOfDateChunks as $repositoriesWithPackageLockOutOfDate) {
            $collectPackageLockJobs = [];

            foreach ($repositoriesWithPackageLockOutOfDate as $repository) {
                $collectPackageLockJobs[] = new CollectPackageLock($repository);

                $collectorLogger->debug('Package lock collection queued', ['repository' => $repository->name]);
            }

            $batch->add($collectPackageLockJobs);
        }
    }

    public function lockKey(): string
    {
        return $this->source;
    }
}
