<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Types;

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;

readonly class SecurityAlertWarning implements AlertType
{
    public function identifier(): string
    {
        return 'security-alert-warning';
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
        return 'compass::alert-type.security-alert-warning';
    }
}
