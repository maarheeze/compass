<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Types;

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypeGroup;

readonly class SiteSchedulerNotRunning implements AlertType
{
    public function group(): AlertTypeGroup
    {
        return AlertTypeGroup::SITE_REPORT;
    }

    public function identifier(): string
    {
        return 'site-scheduler-not-running';
    }

    public function level(): AlertLevel
    {
        return AlertLevel::CRITICAL;
    }

    public function resolvesAutomatically(): bool
    {
        return true;
    }

    public function translationKey(): string
    {
        return 'compass::alert-type.site-scheduler-not-running';
    }
}
