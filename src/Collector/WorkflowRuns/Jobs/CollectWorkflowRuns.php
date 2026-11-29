<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\WorkflowRuns\Jobs;

use Carbon\CarbonImmutable;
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
use Maarheeze\Compass\Collector\Events\WorkflowRunsFailed;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Collector\SubjectJob;
use Maarheeze\Compass\Collector\WorkflowRuns\WorkflowRunsCollector;
use Maarheeze\Compass\Models\Repository;

class CollectWorkflowRuns implements SubjectJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;
    use SerializesModels;

    public function __construct(
        public readonly Repository $repository,
        public readonly CarbonImmutable $since,
    ) {
    }

    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function handle(
        CollectorLogger $collectorLogger,
        Context $context,
        Dispatcher $events,
        SourceDrivers $sourceDrivers,
    ): void {
        $workflowRunsCollector = $sourceDrivers->collector($this->repository->source, WorkflowRunsCollector::class);

        $context->add('repository', $this->repository->name);

        $failedWorkflowRuns = $workflowRunsCollector->failedWorkflowRuns($this->repository->name, $this->since);

        $collectorLogger->debug('Workflow runs collected', ['failed_workflow_run_count' => $failedWorkflowRuns->count()]);

        if ($failedWorkflowRuns->isEmpty()) {
            return;
        }

        $events->dispatch(new WorkflowRunsFailed($this->repository, $failedWorkflowRuns));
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
