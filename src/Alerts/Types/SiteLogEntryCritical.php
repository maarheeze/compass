<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Types;

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;

readonly class SiteLogEntryCritical implements AlertType
{
    public function identifier(): string
    {
        return 'site-log-entry-critical';
    }

    public function level(): AlertLevel
    {
        return AlertLevel::CRITICAL;
    }

    public function resolvesAutomatically(): bool
    {
        return false;
    }

    public function translationKey(): string
    {
        return 'compass::alert-type.site-log-entry-critical';
    }
}
