<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Events;

use Illuminate\Queue\SerializesModels;
use Maarheeze\Compass\Collections\CollectedWorkflowRunCollection;
use Maarheeze\Compass\Models\Repository;

readonly class WorkflowRunsFailed
{
    use SerializesModels;

    public function __construct(
        public Repository $repository,
        public CollectedWorkflowRunCollection $failedWorkflowRuns,
    ) {
    }
}
