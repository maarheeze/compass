<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
use Maarheeze\Compass\View\BadgeType;

class SecurityAlertSeverityBadge extends Component
{
    public readonly BadgeType $badgeType;

    public function __construct(
        public readonly SecurityAlertSeverity $severity,
        private readonly ViewFactory $view,
    ) {
        $this->badgeType = match ($severity) {
            SecurityAlertSeverity::CRITICAL, SecurityAlertSeverity::HIGH => BadgeType::DANGER,
            SecurityAlertSeverity::MEDIUM, SecurityAlertSeverity::LOW => BadgeType::WARNING,
        };
    }

    public function render(): View
    {
        return $this->view->make('compass::components.security-alert-severity-badge');
    }
}
