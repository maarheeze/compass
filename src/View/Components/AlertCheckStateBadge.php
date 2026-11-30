<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Alerts\AlertCheckState;
use Maarheeze\Compass\Alerts\AlertCheckStateClassifier;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\View\AlertCheckStateBadgeType;
use Maarheeze\Compass\View\BadgeType;

class AlertCheckStateBadge extends Component
{
    public readonly BadgeType $badgeType;
    public readonly AlertCheckState $state;

    public function __construct(
        AlertCheck $alertCheck,
        AlertCheckStateBadgeType $alertCheckStateBadgeType,
        AlertCheckStateClassifier $alertCheckStateClassifier,
        private readonly ViewFactory $view,
    ) {
        $this->state = $alertCheckStateClassifier->classify($alertCheck);
        $this->badgeType = $alertCheckStateBadgeType->badgeType($this->state);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.alert-check-state-badge');
    }
}
