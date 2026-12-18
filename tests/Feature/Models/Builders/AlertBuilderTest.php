<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\Types\SiteNotInProduction;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\SiteEndpoint;
use Webmozart\Assert\Assert;

test('not done keeps an open alert', function (): void {
    $openAlert = Alert::factory()
        ->active()
        ->create();

    $notDoneAlerts = Alert::query()
        ->notDone()
        ->get();

    expect($notDoneAlerts->sole()->is($openAlert))
        ->toBeTrue();
});

test('not done leaves out a done alert', function (): void {
    Alert::factory()
        ->done()
        ->create();

    $notDoneAlerts = Alert::query()
        ->notDone()
        ->get();

    expect($notDoneAlerts)
        ->toBeEmpty();
});

test('done keeps a done alert', function (): void {
    $doneAlert = Alert::factory()
        ->done()
        ->create();

    $doneAlerts = Alert::query()
        ->done()
        ->get();

    expect($doneAlerts->sole()->is($doneAlert))
        ->toBeTrue();
});

test('done leaves out an open alert', function (): void {
    Alert::factory()
        ->active()
        ->create();

    $doneAlerts = Alert::query()
        ->done()
        ->get();

    expect($doneAlerts)
        ->toBeEmpty();
});

test('of same subject as keeps an alert of the same subject', function (): void {
    $alert = Alert::factory()->create();

    $alertsOfSameSubject = Alert::query()
        ->ofSameSubjectAs($alert)
        ->get();

    expect($alertsOfSameSubject->sole()->is($alert))
        ->toBeTrue();
});

test('of same subject as leaves out an alert of another subject', function (): void {
    Alert::factory()->create();
    $alertOfAnotherSubject = Alert::factory()->create();

    $alertsOfSameSubject = Alert::query()
        ->ofSameSubjectAs($alertOfAnotherSubject)
        ->get();

    expect($alertsOfSameSubject->sole()->is($alertOfAnotherSubject))
        ->toBeTrue();
});

test('of same type as keeps an alert of the same type', function (): void {
    $alert = Alert::factory()->create();

    $alertsOfSameType = Alert::query()
        ->ofSameTypeAs($alert)
        ->get();

    expect($alertsOfSameType->sole()->is($alert))
        ->toBeTrue();
});

test('of same type as leaves out an alert of another type', function (): void {
    Alert::factory()
        ->siteDebugEnabled()
        ->create();
    $alertOfAnotherType = Alert::factory()
        ->siteNotInProduction()
        ->create();

    $alertsOfSameType = Alert::query()
        ->ofSameTypeAs($alertOfAnotherType)
        ->get();

    expect($alertsOfSameType->sole()->is($alertOfAnotherType))
        ->toBeTrue();
});

test('of type keeps an alert of the type', function (): void {
    $alert = Alert::factory()->create();
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertType($alert->alert_type_identifier);

    $alertsOfType = Alert::query()
        ->ofType($alertType)
        ->get();

    expect($alertsOfType->sole()->is($alert))
        ->toBeTrue();
});

test('of type leaves out an alert of another type', function (): void {
    Alert::factory()
        ->siteDebugEnabled()
        ->create();

    $alertsOfType = Alert::query()
        ->ofType(new SiteNotInProduction())
        ->get();

    expect($alertsOfType)
        ->toBeEmpty();
});

test('with subject loads the site of the report of an endpoint subject', function (): void {
    Alert::factory()
        ->siteEndpointDown()
        ->create();

    $alertWithSubject = Alert::query()
        ->withSubject()
        ->sole();

    expect(Assert::isInstanceOf($alertWithSubject->subject, SiteEndpoint::class)->siteReport->relationLoaded('site'))
        ->toBeTrue();
});

test('with subject loads the repository of a security alert subject', function (): void {
    Alert::factory()
        ->securityAlertCritical()
        ->create();

    $alertWithSubject = Alert::query()
        ->withSubject()
        ->sole();

    expect($alertWithSubject->subject->relationLoaded('repository'))
        ->toBeTrue();
});

test('with subject loads the server of a server monitor subject', function (): void {
    Alert::factory()
        ->serverMonitorAlert()
        ->create();

    $alertWithSubject = Alert::query()
        ->withSubject()
        ->sole();

    expect($alertWithSubject->subject->relationLoaded('server'))
        ->toBeTrue();
});

test('with subject loads the site of a site report subject', function (): void {
    Alert::factory()
        ->siteReportNotAsRequired()
        ->create();

    $alertWithSubject = Alert::query()
        ->withSubject()
        ->sole();

    expect($alertWithSubject->subject->relationLoaded('site'))
        ->toBeTrue();
});

test('listed is the alerts created latest first', function (): void {
    $olderAlert = Alert::factory()->create(['created_at' => fake()->dateTimeBetween('-2 months', '-1 month')]);
    $newerAlert = Alert::factory()->create(['created_at' => fake()->dateTimeBetween('-1 week')]);

    $listedAlerts = Alert::query()->listed();

    expect($listedAlerts->modelKeys())
        ->toEqual([$newerAlert->getKey(), $olderAlert->getKey()]);
});

test('done before keeps an alert done before the moment', function (): void {
    $moment = CarbonImmutable::instance(fake()->dateTime());
    $alertDoneBefore = Alert::factory()
        ->done()
        ->create(['done_at' => $moment->subMinutes(fake()->numberBetween(1, 1000))]);

    $alertsDoneBefore = Alert::query()
        ->doneBefore($moment)
        ->get();

    expect($alertsDoneBefore->sole()->is($alertDoneBefore))
        ->toBeTrue();
});

test('done before leaves out an alert done at or after the moment', function (): void {
    $moment = CarbonImmutable::instance(fake()->dateTime());
    Alert::factory()
        ->done()
        ->create(['done_at' => $moment->addMinutes(fake()->numberBetween(0, 1000))]);

    $alertsDoneBefore = Alert::query()
        ->doneBefore($moment)
        ->get();

    expect($alertsDoneBefore)
        ->toBeEmpty();
});

test('dashboard listed is the alerts that are not done with the highest level first', function (): void {
    $noticeAlert = Alert::factory()
        ->active()
        ->siteBehind()
        ->create();
    $criticalAlert = Alert::factory()
        ->active()
        ->siteEndpointDown()
        ->create();
    Alert::factory()
        ->done()
        ->create();

    $dashboardListedAlerts = Alert::query()->dashboardListed($this->application()->make(AlertTypes::class));

    expect($dashboardListedAlerts->modelKeys())
        ->toEqual([$criticalAlert->getKey(), $noticeAlert->getKey()]);
});

test('subject listed keeps an alert that is not done', function (): void {
    $alert = Alert::factory()
        ->active()
        ->create();

    $subjectListedAlerts = Alert::query()->subjectListed();

    expect($subjectListedAlerts->sole()->is($alert))
        ->toBeTrue();
});

test('subject listed leaves out a done alert', function (): void {
    Alert::factory()
        ->done()
        ->create();

    $subjectListedAlerts = Alert::query()->subjectListed();

    expect($subjectListedAlerts)
        ->toBeEmpty();
});

test('shown is the alert', function (): void {
    $alert = Alert::factory()->create();
    Alert::factory()->create();

    $shownAlert = Alert::query()->shown($alert);

    expect($shownAlert->is($alert))
        ->toBeTrue();
});

test('shown loads the assignee of the alert', function (): void {
    $alert = Alert::factory()->create();

    $shownAlert = Alert::query()->shown($alert);

    expect($shownAlert->relationLoaded('assignee'))
        ->toBeTrue();
});
