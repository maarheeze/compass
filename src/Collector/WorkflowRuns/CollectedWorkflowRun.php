<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\WorkflowRuns;

use Carbon\CarbonImmutable;

readonly class CollectedWorkflowRun
{
    public function __construct(
        public string $workflowPath,
        public WorkflowRunOutcome $outcome,
        public CarbonImmutable $startedAt,
        public string $url,
    ) {
    }
}
