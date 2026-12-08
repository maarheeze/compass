<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Models\SiteReport;

test('last logged at is the stored moment of the level', function (AlertLevel $alertLevel, string $column): void {
    $lastLoggedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $siteReport = SiteReport::factory()->create([$column => $lastLoggedAt]);

    $storedLastLoggedAt = $siteReport->lastLoggedAt($alertLevel);

    expect($storedLastLoggedAt?->equalTo($lastLoggedAt))
        ->toBeTrue();
})->with([
    'critical' => [AlertLevel::CRITICAL, 'critical_last_logged_at'],
    'warning' => [AlertLevel::WARNING, 'warning_last_logged_at'],
    'notice' => [AlertLevel::NOTICE, 'notice_last_logged_at'],
]);
