<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\WorkflowRuns;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedWorkflowRunCollection;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;

interface WorkflowRunsCollector
{
    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function failedWorkflowRuns(string $repositoryName, CarbonImmutable $since): CollectedWorkflowRunCollection;
}
