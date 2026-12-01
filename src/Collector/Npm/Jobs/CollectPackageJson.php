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
use Maarheeze\Compass\Collector\Events\PackageJsonChanged;
use Maarheeze\Compass\Collector\Npm\Json\PackageJsonReader;
use Maarheeze\Compass\Collector\Npm\Json\PackageJsonSynchroniser;
use Maarheeze\Compass\Collector\Npm\NpmFilesCollector;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Collector\SubjectJob;
use Maarheeze\Compass\Models\Repository;
use Throwable;

class CollectPackageJson implements SubjectJob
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
        PackageJsonReader $packageJsonReader,
        PackageJsonSynchroniser $packageJsonSynchroniser,
        SourceDrivers $sourceDrivers,
    ): void {
        $npmFilesCollector = $sourceDrivers->collector($this->repository->source, NpmFilesCollector::class);

        $context->add('repository', $this->repository->name);
        $context->add('file', 'package.json');

        $version = $this->repository->package_json_version;

        if ($version === null) {
            $packageJsonSynchroniser->delete($this->repository);

            $collectorLogger->debug('Package json deleted');

            $events->dispatch(new PackageJsonChanged($this->repository));

            return;
        }

        $packageJsonSummary = $packageJsonReader->read($npmFilesCollector->content($this->repository->name, $version));
        $packageJsonSynchroniser->store($this->repository, $version, $packageJsonSummary);

        $collectorLogger->debug('Package json collected');

        $events->dispatch(new PackageJsonChanged($this->repository));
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
