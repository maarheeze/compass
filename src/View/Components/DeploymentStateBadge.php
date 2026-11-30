<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use LogicException;
use Maarheeze\Compass\Analyser\Deployment\DeploymentState;
use Maarheeze\Compass\View\BadgeType;

class DeploymentStateBadge extends Component
{
    public readonly BadgeType $badgeType;

    public function __construct(
        public readonly DeploymentState $deploymentState,
        private readonly ViewFactory $view,
    ) {
        $this->badgeType = match ($deploymentState) {
            DeploymentState::BEHIND => BadgeType::WARNING,
            DeploymentState::DEPLOYING => BadgeType::INFO,
            DeploymentState::DEPLOYMENT_OVERDUE => BadgeType::DANGER,
            DeploymentState::UNKNOWN => throw new LogicException(),
            DeploymentState::UP_TO_DATE => BadgeType::SUCCESS,
        };
    }

    public function render(): View
    {
        return $this->view->make('compass::components.deployment-state-badge');
    }
}
