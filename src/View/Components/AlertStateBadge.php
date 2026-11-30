<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Alerts\AlertStatus;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\View\BadgeType;

class AlertStateBadge extends Component
{
    public readonly BadgeType $badgeType;
    public readonly AlertStatus|ConditionState $state;

    public function __construct(
        Alert $alert,
        private readonly ViewFactory $view,
    ) {
        $this->badgeType = match ($alert->status) {
            AlertStatus::DONE => BadgeType::NEUTRAL,
            AlertStatus::OPEN => match ($alert->condition) {
                ConditionState::ACTIVE => BadgeType::DANGER,
                ConditionState::NOT_APPLICABLE, ConditionState::RESOLVED => BadgeType::SUCCESS,
            },
        };
        $this->state = match ($alert->status) {
            AlertStatus::DONE => $alert->status,
            AlertStatus::OPEN => $alert->condition,
        };
    }

    public function render(): View
    {
        return $this->view->make('compass::components.alert-state-badge');
    }
}
