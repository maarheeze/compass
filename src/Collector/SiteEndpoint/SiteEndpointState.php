<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteEndpoint;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum SiteEndpointState: string implements LabelledEnum
{
    case DOWN = 'down';
    case DOWN_NOT_ALERTED = 'down_not_alerted';
    case MAINTENANCE = 'maintenance';
    case UP = 'up';

    public function isFailure(): bool
    {
        return match ($this) {
            self::DOWN,
            self::DOWN_NOT_ALERTED => true,
            self::MAINTENANCE,
            self::UP => false,
        };
    }

    public function labelKey(): string
    {
        return sprintf('compass::site-endpoint-state.%s', $this->name);
    }
}
