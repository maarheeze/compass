<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Collector\SiteReports\CollectedLastLoggedAt;
use Maarheeze\Compass\Models\SiteReport;

test('last logged at is the moment of the level', function (AlertLevel $alertLevel): void {
    $criticalLastLoggedAt = CarbonImmutable::instance(fake()->dateTime());
    $noticeLastLoggedAt = CarbonImmutable::instance(fake()->dateTime());
    $warningLastLoggedAt = CarbonImmutable::instance(fake()->dateTime());
    $collectedLastLoggedAt = new CollectedLastLoggedAt($criticalLastLoggedAt, $noticeLastLoggedAt, $warningLastLoggedAt);
    $lastLoggedAtByAlertLevel = [
        AlertLevel::CRITICAL->value => $criticalLastLoggedAt,
        AlertLevel::NOTICE->value => $noticeLastLoggedAt,
        AlertLevel::WARNING->value => $warningLastLoggedAt,
    ];

    $lastLoggedAt = $collectedLastLoggedAt->lastLoggedAt($alertLevel);

    expect($lastLoggedAt)
        ->toBe($lastLoggedAtByAlertLevel[$alertLevel->value]);
})->with(AlertLevel::cases());

test('has new log entry is true for a moment the report has none of', function (): void {
    $siteReport = SiteReport::factory()->create(['critical_last_logged_at' => null]);
    $collectedLastLoggedAt = new CollectedLastLoggedAt(CarbonImmutable::instance(fake()->dateTime()), null, null);

    $hasNewLogEntry = $collectedLastLoggedAt->hasNewLogEntry(AlertLevel::CRITICAL, $siteReport);

    expect($hasNewLogEntry)
        ->toBeTrue();
});

test('has new log entry is true for a moment after the stored one', function (): void {
    $storedLastLoggedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $siteReport = SiteReport::factory()->create(['critical_last_logged_at' => $storedLastLoggedAt]);
    $collectedLastLoggedAt = new CollectedLastLoggedAt($storedLastLoggedAt->addSecond(), null, null);

    $hasNewLogEntry = $collectedLastLoggedAt->hasNewLogEntry(AlertLevel::CRITICAL, $siteReport);

    expect($hasNewLogEntry)
        ->toBeTrue();
});

test('has new log entry is false for the stored moment', function (): void {
    $storedLastLoggedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $siteReport = SiteReport::factory()->create(['critical_last_logged_at' => $storedLastLoggedAt]);
    $collectedLastLoggedAt = new CollectedLastLoggedAt($storedLastLoggedAt, null, null);

    $hasNewLogEntry = $collectedLastLoggedAt->hasNewLogEntry(AlertLevel::CRITICAL, $siteReport);

    expect($hasNewLogEntry)
        ->toBeFalse();
});

test('has new log entry is false without a moment', function (): void {
    $siteReport = SiteReport::factory()->create();
    $collectedLastLoggedAt = new CollectedLastLoggedAt(null, null, null);

    $hasNewLogEntry = $collectedLastLoggedAt->hasNewLogEntry(AlertLevel::CRITICAL, $siteReport);

    expect($hasNewLogEntry)
        ->toBeFalse();
});
