<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use Maarheeze\Compass\View\BadgeType;
use Maarheeze\Compass\View\Components\DeploymentStatusBadge;
use Webmozart\Assert\Assert;

test('badge type follows the deployment status', function (DeploymentStatus $deploymentStatus, BadgeType $badgeType): void {
    $deploymentStatusBadge = $this->application()->make(DeploymentStatusBadge::class, ['status' => $deploymentStatus]);

    expect($deploymentStatusBadge->badgeType)
        ->toBe($badgeType);
})->with([
    'cancelled' => [DeploymentStatus::CANCELLED, BadgeType::NEUTRAL],
    'failed' => [DeploymentStatus::FAILED, BadgeType::DANGER],
    'queued' => [DeploymentStatus::QUEUED, BadgeType::INFO],
    'running' => [DeploymentStatus::RUNNING, BadgeType::INFO],
    'succeeded' => [DeploymentStatus::SUCCEEDED, BadgeType::SUCCESS],
]);

test('render renders the deployment status badge view', function (): void {
    $deploymentStatusBadge = $this->application()->make(DeploymentStatusBadge::class, [
        'status' => Assert::isInstanceOf(fake()->randomElement(DeploymentStatus::cases()), DeploymentStatus::class),
    ]);

    expect($deploymentStatusBadge->render()->name())
        ->toBe('compass::components.deployment-status-badge');
});
