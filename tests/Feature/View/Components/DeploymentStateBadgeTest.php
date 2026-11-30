<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Deployment\DeploymentState;
use Maarheeze\Compass\View\BadgeType;
use Maarheeze\Compass\View\Components\DeploymentStateBadge;

test('badge type follows the deployment state', function (DeploymentState $deploymentState, BadgeType $badgeType): void {
    $deploymentStateBadge = $this->application()->make(DeploymentStateBadge::class, ['deploymentState' => $deploymentState]);

    expect($deploymentStateBadge->badgeType)
        ->toBe($badgeType);
})->with([
    'behind' => [DeploymentState::BEHIND, BadgeType::WARNING],
    'deploying' => [DeploymentState::DEPLOYING, BadgeType::INFO],
    'deployment overdue' => [DeploymentState::DEPLOYMENT_OVERDUE, BadgeType::DANGER],
    'up to date' => [DeploymentState::UP_TO_DATE, BadgeType::SUCCESS],
]);

test('is not built for an unknown deployment state', function (): void {
    $this->application()->make(DeploymentStateBadge::class, ['deploymentState' => DeploymentState::UNKNOWN]);
})->throws(LogicException::class);

test('render renders the deployment state badge view', function (): void {
    $deploymentStateBadge = $this->application()->make(DeploymentStateBadge::class, ['deploymentState' => DeploymentState::UP_TO_DATE]);

    expect($deploymentStateBadge->render()->name())
        ->toBe('compass::components.deployment-state-badge');
});
