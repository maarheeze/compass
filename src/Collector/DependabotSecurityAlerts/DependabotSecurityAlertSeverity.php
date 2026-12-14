<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityAlerts;

enum DependabotSecurityAlertSeverity: string
{
    case CRITICAL = 'critical';
    case HIGH = 'high';
    case LOW = 'low';
    case MEDIUM = 'medium';
}
