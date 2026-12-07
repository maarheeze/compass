<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Types;

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypeGroup;

readonly class ServerMonitorMissing implements AlertType
{
    public function group(): AlertTypeGroup
    {
        return AlertTypeGroup::HOSTING_PROVIDER;
    }

    public function identifier(): string
    {
        return 'server-monitor-missing';
    }

    public function level(): AlertLevel
    {
        return AlertLevel::WARNING;
    }

    public function resolvesAutomatically(): bool
    {
        return true;
    }

    public function translationKey(): string
    {
        return 'compass::alert-type.server-monitor-missing';
    }
}
