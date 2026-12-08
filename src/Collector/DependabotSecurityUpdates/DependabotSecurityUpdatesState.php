<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityUpdates;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum DependabotSecurityUpdatesState: string implements LabelledEnum
{
    case DISABLED = 'disabled';
    case ENABLED = 'enabled';
    case PAUSED = 'paused';

    public function labelKey(): string
    {
        return sprintf('compass::dependabot-security-updates-state.%s', $this->name);
    }
}
