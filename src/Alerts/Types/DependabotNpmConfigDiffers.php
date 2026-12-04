<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Types;

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypeGroup;

readonly class DependabotNpmConfigDiffers implements AlertType
{
    public function group(): AlertTypeGroup
    {
        return AlertTypeGroup::DEPENDABOT;
    }

    public function identifier(): string
    {
        return 'dependabot-npm-config-differs';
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
        return 'compass::alert-type.dependabot-npm-config-differs';
    }
}
