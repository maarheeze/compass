<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum SiteReportStatus: string implements LabelledEnum
{
    case INCORRECT = 'incorrect';
    case OK = 'ok';
    case UNAUTHORISED = 'unauthorised';
    case UNKNOWN = 'unknown';

    public function labelKey(): string
    {
        return sprintf('compass::site-report-status.%s', $this->name);
    }
}
