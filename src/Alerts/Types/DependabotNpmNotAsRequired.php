<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Types;

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;

readonly class DependabotNpmNotAsRequired implements AlertType
{
    public function identifier(): string
    {
        return 'dependabot-npm-not-as-required';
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
        return 'compass::alert-type.dependabot-npm-not-as-required';
    }
}
