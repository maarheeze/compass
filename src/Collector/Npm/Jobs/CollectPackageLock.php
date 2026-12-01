<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Npm\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use JsonException;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\Events\PackageLockChanged;
use Maarheeze\Compass\Collector\Npm\Lock\PackageLockReader;
use Maarheeze\Compass\Collector\Npm\Lock\PackageLockSynchroniser;
use Maarheeze\Compass\Collector\Npm\NpmFilesCollector;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Collector\SubjectJob;
use Maarheeze\Compass\Models\Repository;
use Throwable;

class CollectPackageLock implements SubjectJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;
    use SerializesModels;

    public function __construct(
        public readonly Repository $repository,
    ) {
    }

    /**
     * @throws CollectingFailed
     * @throws JsonException
     * @throws RequestBudgetExhausted
     * @throws Throwable
     */
    public function handle(
        CollectorLogger $collectorLogger,
        Context $context,
        Dispatcher $events,
        PackageLockReader $packageLockReader,
        PackageLockSynchroniser $packageLockSynchroniser,
        SourceDrivers $sourceDrivers,
    ): void {
        $npmFilesCollector = $sourceDrivers->collector($this->repository->source, NpmFilesCollector::class);

        $context->add('repository', $this->repository->name);
        $context->add('file', 'package-lock.json');

        $version = $this->repository->package_lock_version;

        if ($version === null) {
            $packageLockSynchroniser->delete($this->repository);

            $collectorLogger->debug('Package lock deleted');

            $events->dispatch(new PackageLockChanged($this->repository));

            return;
        }

        $packageLockSummary = $packageLockReader->read($npmFilesCollector->content($this->repository->name, $version));
        $packageLockSynchroniser->store($this->repository, $version, $packageLockSummary);

        $collectorLogger->debug('Package lock collected');

        $events->dispatch(new PackageLockChanged($this->repository));
    }

    public function lockKey(): string
    {
        return $this->repository->id->toString();
    }

    public function skipsSubject(): bool
    {
        return false;
    }

    public function subject(): AlertSubject&Model
    {
        return $this->repository;
    }
}
