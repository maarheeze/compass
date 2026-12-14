<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\View\Components\AlertSubjectBreadcrumb;

test('subject list url is the repository list for a repository', function (): void {
    $repository = Repository::factory()->create();

    $alertSubjectBreadcrumb = $this->application()->make(AlertSubjectBreadcrumb::class, ['alertSubject' => $repository]);

    expect($alertSubjectBreadcrumb->subjectListUrl)
        ->toBe(route(RouteName::REPOSITORIES));
});

test('subject list url is the site list for a site, its report or its endpoint', function (): void {
    $alertSubject = fake()->randomElement([
        Site::factory()->create(),
        SiteReport::factory()->create(),
        SiteEndpoint::factory()->create(),
    ]);

    $alertSubjectBreadcrumb = $this->application()->make(AlertSubjectBreadcrumb::class, ['alertSubject' => $alertSubject]);

    expect($alertSubjectBreadcrumb->subjectListUrl)
        ->toBe(route(RouteName::SITES));
});

test('subject list url is the server list for a server or its monitor', function (): void {
    $alertSubject = fake()->randomElement([
        Server::factory()->create(),
        ServerMonitor::factory()->create(),
    ]);

    $alertSubjectBreadcrumb = $this->application()->make(AlertSubjectBreadcrumb::class, ['alertSubject' => $alertSubject]);

    expect($alertSubjectBreadcrumb->subjectListUrl)
        ->toBe(route(RouteName::SERVERS));
});

test('subject list label is the navigation label of the repository list for a repository', function (): void {
    $repository = Repository::factory()->create();

    $alertSubjectBreadcrumb = $this->application()->make(AlertSubjectBreadcrumb::class, ['alertSubject' => $repository]);

    expect($alertSubjectBreadcrumb->subjectListLabel)
        ->toBe($this->application()
            ->make(Translator::class)
            ->get('compass::navigation.repositories'));
});

test('subject list label is the navigation label of the site list for a site', function (): void {
    $site = Site::factory()->create();

    $alertSubjectBreadcrumb = $this->application()->make(AlertSubjectBreadcrumb::class, ['alertSubject' => $site]);

    expect($alertSubjectBreadcrumb->subjectListLabel)
        ->toBe($this->application()
            ->make(Translator::class)
            ->get('compass::navigation.sites'));
});

test('render renders the alert subject breadcrumb view', function (): void {
    $site = Site::factory()->create();

    $alertSubjectBreadcrumb = $this->application()->make(AlertSubjectBreadcrumb::class, ['alertSubject' => $site]);

    expect($alertSubjectBreadcrumb->render()->name())
        ->toBe('compass::components.alert-subject-breadcrumb');
});

test('subject list url is the repository list for a security alert', function (): void {
    $securityAlert = SecurityAlert::factory()
        ->for(Repository::factory())
        ->create();

    $alertSubjectBreadcrumb = $this->application()->make(AlertSubjectBreadcrumb::class, ['alertSubject' => $securityAlert]);

    expect($alertSubjectBreadcrumb->subjectListUrl)
        ->toBe(route(RouteName::REPOSITORIES));
});
