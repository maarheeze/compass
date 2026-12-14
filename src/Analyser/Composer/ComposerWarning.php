<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Composer;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum ComposerWarning implements LabelledEnum
{
    case LIBRARY_WITH_LOCK;
    case MISSING_TYPE;
    case PROJECT_WITHOUT_LOCK;
    case UNKNOWN_TYPE;

    public function labelKey(): string
    {
        return sprintf('compass::composer-warning.%s', $this->name);
    }
}
