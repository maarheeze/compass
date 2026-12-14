<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SecurityAlerts;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum SecurityAlertSeverity: string implements LabelledEnum
{
    case CRITICAL = 'critical';
    case HIGH = 'high';
    case LOW = 'low';
    case MEDIUM = 'medium';

    /**
     * @return list<self>
     */
    public static function mostSevereFirst(): array
    {
        return [
            self::CRITICAL,
            self::HIGH,
            self::MEDIUM,
            self::LOW,
        ];
    }

    public function labelKey(): string
    {
        return sprintf('compass::security-alert-severity.%s', $this->name);
    }
}
