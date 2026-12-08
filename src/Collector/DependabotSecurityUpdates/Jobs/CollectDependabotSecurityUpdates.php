<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityUpdates\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesCollector;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesSynchroniser;
use Maarheeze\Compass\Collector\Events\DependabotSecurityUpdatesCollected;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Collector\SubjectJob;
use Maarheeze\Compass\Models\Repository;

class CollectDependabotSecurityUpdates implements SubjectJob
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
     * @throws RequestBudgetExhausted
     */
    public function handle(
        CollectorLogger $collectorLogger,
        Context $context,
        DependabotSecurityUpdatesSynchroniser $dependabotSecurityUpdatesSynchroniser,
        Dispatcher $events,
        SourceDrivers $sourceDrivers,
    ): void {
        $dependabotSecurityUpdatesCollector = $sourceDrivers->collector(
            $this->repository->source,
            DependabotSecurityUpdatesCollector::class,
        );

        $context->add('repository', $this->repository->name);

        $collectedDependabotSecurityUpdates = $dependabotSecurityUpdatesCollector->dependabotSecurityUpdates(
            $this->repository->name,
        );
        $dependabotSecurityUpdatesSynchroniser->storeDependabotSecurityUpdates(
            $this->repository,
            $collectedDependabotSecurityUpdates,
        );

        $collectorLogger->debug('Dependabot security updates collected', [
            'dependabot_security_updates_state' => $collectedDependabotSecurityUpdates->dependabotSecurityUpdatesState->value,
        ]);

        $events->dispatch(new DependabotSecurityUpdatesCollected($this->repository));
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
