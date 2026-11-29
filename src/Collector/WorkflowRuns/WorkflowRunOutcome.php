<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\WorkflowRuns;

enum WorkflowRunOutcome: string
{
    case FAILURE = 'failure';
    case STARTUP_FAILURE = 'startup_failure';
    case TIMED_OUT = 'timed_out';
}
