<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\Types\SiteNotInProduction;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Models\User;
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

test('of site keeps an alert of the site', function (): void {
    $site = Site::factory()->create();
    $siteAlert = Alert::factory()
        ->siteMissing()
        ->for($site, 'subject')
        ->create();

    $siteAlerts = Alert::query()
        ->ofSite($site)
        ->get();

    expect($siteAlerts->sole()->is($siteAlert))
        ->toBeTrue();
});

test('of site keeps an alert of an endpoint of the site', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $siteEndpointAlert = Alert::factory()
        ->siteEndpointDown()
        ->for($siteEndpoint, 'subject')
        ->create();

    $siteAlerts = Alert::query()
        ->ofSite($siteEndpoint->siteReport->site)
        ->get();

    expect($siteAlerts->sole()->is($siteEndpointAlert))
        ->toBeTrue();
});

test('of repository keeps an alert of the repository', function (): void {
    $repository = Repository::factory()->create();
    $repositoryAlert = Alert::factory()
        ->repositoryMissing()
        ->for($repository, 'subject')
        ->create();

    $repositoryAlerts = Alert::query()
        ->ofRepository($repository)
        ->get();

    expect($repositoryAlerts->sole()->is($repositoryAlert))
        ->toBeTrue();
});

test('of repository keeps an alert of a security alert of the repository', function (): void {
    $securityAlert = SecurityAlert::factory()
        ->for(Repository::factory())
        ->create();
    $securityAlertAlert = Alert::factory()
        ->securityAlertCritical()
        ->for($securityAlert, 'subject')
        ->create();

    $repositoryAlerts = Alert::query()
        ->ofRepository(Assert::isInstanceOf($securityAlert->repository, Repository::class))
        ->get();

    expect($repositoryAlerts->sole()->is($securityAlertAlert))
        ->toBeTrue();
});

test('of repository leaves out an alert of a security alert of another repository', function (): void {
    Alert::factory()
        ->securityAlertCritical()
        ->create();

    $repositoryAlerts = Alert::query()
        ->ofRepository(Repository::factory()->create())
        ->get();

    expect($repositoryAlerts)
        ->toBeEmpty();
});

test('of server keeps an alert of the server', function (): void {
    $server = Server::factory()->create();
    $serverAlert = Alert::factory()
        ->for($server, 'subject')
        ->create();

    $serverAlerts = Alert::query()
        ->ofServer($server)
        ->get();

    expect($serverAlerts->sole()->is($serverAlert))
        ->toBeTrue();
});

test('of server keeps an alert of a monitor of the server', function (): void {
    $serverMonitor = ServerMonitor::factory()->create();
    $serverMonitorAlert = Alert::factory()
        ->serverMonitorAlert()
        ->for($serverMonitor, 'subject')
        ->create();

    $serverAlerts = Alert::query()
        ->ofServer($serverMonitor->server)
        ->get();

    expect($serverAlerts->sole()->is($serverMonitorAlert))
        ->toBeTrue();
});

test('of server leaves out an alert of a monitor of another server', function (): void {
    Alert::factory()
        ->serverMonitorAlert()
        ->create();

    $serverAlerts = Alert::query()
        ->ofServer(Server::factory()->create())
        ->get();

    expect($serverAlerts)
        ->toBeEmpty();
});

test('of site keeps an alert of a report of the site', function (): void {
    $siteReport = SiteReport::factory()->create();
    $siteReportAlert = Alert::factory()
        ->siteDebugEnabled()
        ->for($siteReport, 'subject')
        ->create();

    $siteAlerts = Alert::query()
        ->ofSite($siteReport->site)
        ->get();

    expect($siteAlerts->sole()->is($siteReportAlert))
        ->toBeTrue();
});

test('of site leaves out the alerts of another site, its reports and its endpoints', function (): void {
    Alert::factory()
        ->siteMissing()
        ->create();
    Alert::factory()
        ->siteDebugEnabled()
        ->create();
    Alert::factory()
        ->siteEndpointDown()
        ->create();

    $siteAlerts = Alert::query()
        ->ofSite(Site::factory()->create())
        ->get();

    expect($siteAlerts)
        ->toBeEmpty();
});

test('assigned keeps an assigned alert', function (): void {
    $assignedAlert = Alert::factory()->create(['assignee_id' => User::factory()]);

    $assignedAlerts = Alert::query()
        ->assigned()
        ->get();

    expect($assignedAlerts->sole()->is($assignedAlert))
        ->toBeTrue();
});

test('assigned leaves out an unassigned alert', function (): void {
    Alert::factory()->create(['assignee_id' => null]);

    $assignedAlerts = Alert::query()
        ->assigned()
        ->get();

    expect($assignedAlerts)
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

test('not assigned to keeps an unassigned alert', function (): void {
    $unassignedAlert = Alert::factory()->create(['assignee_id' => null]);

    $alertsNotAssignedToUser = Alert::query()
        ->notAssignedTo(User::factory()->create())
        ->get();

    expect($alertsNotAssignedToUser->sole()->is($unassignedAlert))
        ->toBeTrue();
});

test('not assigned to keeps an alert assigned to another user', function (): void {
    $alertAssignedToAnotherUser = Alert::factory()->create(['assignee_id' => User::factory()]);

    $alertsNotAssignedToUser = Alert::query()
        ->notAssignedTo(User::factory()->create())
        ->get();

    expect($alertsNotAssignedToUser->sole()->is($alertAssignedToAnotherUser))
        ->toBeTrue();
});

test('not assigned to leaves out an alert assigned to the user', function (): void {
    $user = User::factory()->create();
    Alert::factory()->create(['assignee_id' => $user->id]);

    $alertsNotAssignedToUser = Alert::query()
        ->notAssignedTo($user)
        ->get();

    expect($alertsNotAssignedToUser)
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
        ->siteDebugEnabled()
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
