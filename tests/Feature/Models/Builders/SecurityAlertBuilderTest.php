<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

test('listed is the security alerts most severe first', function (): void {
    $lowSecurityAlert = SecurityAlert::factory()->create([
        'severity' => SecurityAlertSeverity::LOW,
    ]);
    $mediumSecurityAlert = SecurityAlert::factory()->create([
        'severity' => SecurityAlertSeverity::MEDIUM,
    ]);
    $criticalSecurityAlert = SecurityAlert::factory()->create([
        'severity' => SecurityAlertSeverity::CRITICAL,
    ]);
    $highSecurityAlert = SecurityAlert::factory()->create([
        'severity' => SecurityAlertSeverity::HIGH,
    ]);

    $listedSecurityAlerts = SecurityAlert::query()->listed();

    expect($listedSecurityAlerts->modelKeys())
        ->toEqual([
            $criticalSecurityAlert->getKey(),
            $highSecurityAlert->getKey(),
            $mediumSecurityAlert->getKey(),
            $lowSecurityAlert->getKey(),
        ]);
});

test('listed is the security alerts of one severity opened oldest first', function (): void {
    $severity = Assert::isInstanceOf(
        fake()->randomElement(SecurityAlertSeverity::cases()),
        SecurityAlertSeverity::class,
    );
    $newerSecurityAlert = SecurityAlert::factory()->create([
        'severity' => $severity,
        'opened_at' => fake()->dateTimeBetween('-1 month'),
    ]);
    $olderSecurityAlert = SecurityAlert::factory()->create([
        'severity' => $severity,
        'opened_at' => fake()->dateTimeBetween('-2 months', '-1 month'),
    ]);

    $listedSecurityAlerts = SecurityAlert::query()->listed();

    expect($listedSecurityAlerts->modelKeys())
        ->toEqual([$olderSecurityAlert->getKey(), $newerSecurityAlert->getKey()]);
});

test('not returned by run keeps a security alert returned by another run', function (): void {
    $securityAlert = SecurityAlert::factory()->create();

    $securityAlertsNotReturnedByRun = SecurityAlert::query()
        ->notReturnedByRun(Uuid::generate())
        ->get();

    expect($securityAlertsNotReturnedByRun->sole()->is($securityAlert))
        ->toBeTrue();
});

test('not returned by run leaves out a security alert returned by the run', function (): void {
    $securityAlert = SecurityAlert::factory()->create();

    $securityAlertsNotReturnedByRun = SecurityAlert::query()
        ->notReturnedByRun($securityAlert->run_id)
        ->get();

    expect($securityAlertsNotReturnedByRun)
        ->toBeEmpty();
});

test('of external references keeps a security alert with one of the references', function (): void {
    $securityAlert = SecurityAlert::factory()->create();

    $securityAlertsOfExternalReferences = SecurityAlert::query()
        ->ofExternalReferences(new Collection([$securityAlert->external_reference]))
        ->get();

    expect($securityAlertsOfExternalReferences->sole()->is($securityAlert))
        ->toBeTrue();
});

test('of external references leaves out a security alert with another reference', function (): void {
    SecurityAlert::factory()->create();

    $securityAlertsOfExternalReferences = SecurityAlert::query()
        ->ofExternalReferences(new Collection([fake()->unique()->sha1()]))
        ->get();

    expect($securityAlertsOfExternalReferences)
        ->toBeEmpty();
});

test('of source keeps a security alert of the source', function (): void {
    $securityAlert = SecurityAlert::factory()->create();

    $securityAlertsOfSource = SecurityAlert::query()
        ->ofSource($securityAlert->source)
        ->get();

    expect($securityAlertsOfSource->sole()->is($securityAlert))
        ->toBeTrue();
});

test('of source leaves out a security alert of another source', function (): void {
    SecurityAlert::factory()->create(['source' => fake()->unique()->slug()]);

    $securityAlertsOfSource = SecurityAlert::query()
        ->ofSource(fake()->unique()->slug())
        ->get();

    expect($securityAlertsOfSource)
        ->toBeEmpty();
});

test('open keeps a security alert that is not closed', function (): void {
    $securityAlert = SecurityAlert::factory()->create();

    $openSecurityAlerts = SecurityAlert::query()
        ->open()
        ->get();

    expect($openSecurityAlerts->sole()->is($securityAlert))
        ->toBeTrue();
});

test('open leaves out a closed security alert', function (): void {
    SecurityAlert::factory()->create(['closed_at' => fake()->dateTime()]);

    $openSecurityAlerts = SecurityAlert::query()
        ->open()
        ->get();

    expect($openSecurityAlerts)
        ->toBeEmpty();
});

test('linked to repository keeps a security alert of a stored repository', function (): void {
    $securityAlert = SecurityAlert::factory()
        ->for(Repository::factory())
        ->create();

    $securityAlertsLinkedToRepository = SecurityAlert::query()
        ->linkedToRepository()
        ->get();

    expect($securityAlertsLinkedToRepository->sole()->is($securityAlert))
        ->toBeTrue();
});

test('linked to repository leaves out a security alert without a stored repository', function (): void {
    SecurityAlert::factory()->create(['repository_id' => null]);

    $securityAlertsLinkedToRepository = SecurityAlert::query()
        ->linkedToRepository()
        ->get();

    expect($securityAlertsLinkedToRepository)
        ->toBeEmpty();
});

test('closed keeps a closed security alert', function (): void {
    $securityAlert = SecurityAlert::factory()->create(['closed_at' => fake()->dateTime()]);

    $closedSecurityAlerts = SecurityAlert::query()
        ->closed()
        ->get();

    expect($closedSecurityAlerts->sole()->is($securityAlert))
        ->toBeTrue();
});

test('closed leaves out an open security alert', function (): void {
    SecurityAlert::factory()->create();

    $closedSecurityAlerts = SecurityAlert::query()
        ->closed()
        ->get();

    expect($closedSecurityAlerts)
        ->toBeEmpty();
});

test('without any alert keeps a security alert without alerts', function (): void {
    $securityAlert = SecurityAlert::factory()->create();

    $securityAlertsWithoutAnyAlert = SecurityAlert::query()
        ->withoutAnyAlert()
        ->get();

    expect($securityAlertsWithoutAnyAlert->sole()->is($securityAlert))
        ->toBeTrue();
});

test('without any alert leaves out a security alert with an alert of a type that is not registered', function (): void {
    $securityAlert = SecurityAlert::factory()
        ->for(Repository::factory())
        ->create();
    Alert::factory()
        ->for($securityAlert, 'subject')
        ->create(['alert_type_identifier' => fake()->slug()]);

    $securityAlertsWithoutAnyAlert = SecurityAlert::query()
        ->withoutAnyAlert()
        ->get();

    expect($securityAlertsWithoutAnyAlert)
        ->toBeEmpty();
});
