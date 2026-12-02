<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum SiteClientSettingsCheck: string implements LabelledEnum
{
    case AUTOMATIC = 'automatic';
    case DISABLED = 'disabled';
    case ENABLED = 'enabled';

    public function labelKey(): string
    {
        return sprintf('compass::site-client-settings-check.%s', $this->name);
    }
}
