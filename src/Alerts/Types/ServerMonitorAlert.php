<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Types;

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;

readonly class ServerMonitorAlert implements AlertType
{
    public function identifier(): string
    {
        return 'server-monitor-alert';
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
        return 'compass::alert-type.server-monitor-alert';
    }
}
