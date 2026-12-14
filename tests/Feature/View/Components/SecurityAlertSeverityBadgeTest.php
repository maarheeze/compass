<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
use Maarheeze\Compass\View\BadgeType;
use Maarheeze\Compass\View\Components\SecurityAlertSeverityBadge;
use Webmozart\Assert\Assert;

test('badge type follows the severity', function (SecurityAlertSeverity $severity, BadgeType $badgeType): void {
    $securityAlertSeverityBadge = $this->application()->make(SecurityAlertSeverityBadge::class, ['severity' => $severity]);

    expect($securityAlertSeverityBadge->badgeType)
        ->toBe($badgeType);
})->with([
    'critical' => [SecurityAlertSeverity::CRITICAL, BadgeType::DANGER],
    'high' => [SecurityAlertSeverity::HIGH, BadgeType::DANGER],
    'medium' => [SecurityAlertSeverity::MEDIUM, BadgeType::WARNING],
    'low' => [SecurityAlertSeverity::LOW, BadgeType::WARNING],
]);

test('render renders the security alert severity badge view', function (): void {
    $securityAlertSeverityBadge = $this->application()->make(SecurityAlertSeverityBadge::class, [
        'severity' => Assert::isInstanceOf(
            fake()->randomElement(SecurityAlertSeverity::cases()),
            SecurityAlertSeverity::class,
        ),
    ]);

    expect($securityAlertSeverityBadge->render()->name())
        ->toBe('compass::components.security-alert-severity-badge');
});
