<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Dependabot;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum DependabotNotAsRequiredCause implements LabelledEnum
{
    case BROKEN_RULE;
    case MISSING_ENTRY;
    case UNREADABLE_FILE;

    public function labelKey(): string
    {
        return sprintf('compass::dependabot-not-as-required-cause.%s', $this->name);
    }
}
