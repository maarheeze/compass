<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Processes;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum SchedulerHealth implements LabelledEnum
{
    case NEVER_RAN;
    case NO_TASKS;
    case OVERDUE;
    case RUNNING;
    case UNKNOWN;

    public function isJudged(): bool
    {
        return match ($this) {
            self::NEVER_RAN, self::OVERDUE, self::RUNNING => true,
            self::NO_TASKS, self::UNKNOWN => false,
        };
    }

    public function labelKey(): string
    {
        return sprintf('compass::scheduler-health.%s', $this->name);
    }
}
