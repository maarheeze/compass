<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Issues;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum IssuePriority: string implements LabelledEnum
{
    case HIGH = 'high';
    case LOW = 'low';
    case MEDIUM = 'medium';
    case URGENT = 'urgent';

    public function labelKey(): string
    {
        return sprintf('compass::issue-priority.%s', $this->name);
    }
}
