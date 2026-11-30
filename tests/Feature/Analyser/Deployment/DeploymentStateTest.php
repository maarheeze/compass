<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Deployment\DeploymentState;

test('has a badge unless the deployment state is unknown', function (DeploymentState $deploymentState, bool $hasBadge): void {
    expect($deploymentState->hasBadge())
        ->toBe($hasBadge);
})->with([
    'behind' => [DeploymentState::BEHIND, true],
    'deploying' => [DeploymentState::DEPLOYING, true],
    'deployment overdue' => [DeploymentState::DEPLOYMENT_OVERDUE, true],
    'unknown' => [DeploymentState::UNKNOWN, false],
    'up to date' => [DeploymentState::UP_TO_DATE, true],
]);
