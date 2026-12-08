<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Types;

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;

readonly class SiteMissing implements AlertType
{
    public function identifier(): string
    {
        return 'site-missing';
    }

    public function level(): AlertLevel
    {
        return AlertLevel::NOTICE;
    }

    public function resolvesAutomatically(): bool
    {
        return true;
    }

    public function translationKey(): string
    {
        return 'compass::alert-type.site-missing';
    }
}
