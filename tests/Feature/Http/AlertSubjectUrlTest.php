<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\AlertSubjectUrl;
use Maarheeze\Compass\Http\EndpointPathRouteParameter;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;

test('url is the compass page of a repository', function (): void {
    $repository = Repository::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $url = $alertSubjectUrl->url($repository);

    expect($url)
        ->toBe(route(RouteName::REPOSITORY, $repository));
});

test('url is the compass page of a site', function (): void {
    $site = Site::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $url = $alertSubjectUrl->url($site);

    expect($url)
        ->toBe(route(RouteName::SITE, $site));
});

test('url is the check history of a site endpoint', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $endpointPathRouteParameter = $this->application()->make(EndpointPathRouteParameter::class);

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $url = $alertSubjectUrl->url($siteEndpoint);

    expect($url)
        ->toBe(route(RouteName::SITE_ENDPOINT_CHECKS, [
            $siteEndpoint->siteReport->site,
            $endpointPathRouteParameter->encode($siteEndpoint->path),
        ]));
});

test('url is the compass page of the server of a server monitor', function (): void {
    $serverMonitor = ServerMonitor::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $url = $alertSubjectUrl->url($serverMonitor);

    expect($url)
        ->toBe(route(RouteName::SERVER, $serverMonitor->server));
});

test('url is the compass page of the site of a site report', function (): void {
    $siteReport = SiteReport::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $url = $alertSubjectUrl->url($siteReport);

    expect($url)
        ->toBe(route(RouteName::SITE, $siteReport->site));
});

test('subject page url is the compass page of a repository', function (): void {
    $repository = Repository::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $subjectPageUrl = $alertSubjectUrl->subjectPageUrl($repository);

    expect($subjectPageUrl)
        ->toBe(route(RouteName::REPOSITORY, $repository));
});

test('subject page url is the compass page of a site', function (): void {
    $site = Site::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $subjectPageUrl = $alertSubjectUrl->subjectPageUrl($site);

    expect($subjectPageUrl)
        ->toBe(route(RouteName::SITE, $site));
});

test('subject page url is the compass page of the server of a server monitor', function (): void {
    $serverMonitor = ServerMonitor::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $subjectPageUrl = $alertSubjectUrl->subjectPageUrl($serverMonitor);

    expect($subjectPageUrl)
        ->toBe(route(RouteName::SERVER, $serverMonitor->server));
});

test('subject page url is the compass page of the site of a site endpoint', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $subjectPageUrl = $alertSubjectUrl->subjectPageUrl($siteEndpoint);

    expect($subjectPageUrl)
        ->toBe(route(RouteName::SITE, $siteEndpoint->siteReport->site));
});

test('subject page url is the compass page of the site of a site report', function (): void {
    $siteReport = SiteReport::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $subjectPageUrl = $alertSubjectUrl->subjectPageUrl($siteReport);

    expect($subjectPageUrl)
        ->toBe(route(RouteName::SITE, $siteReport->site));
});

test('url is the compass page of a server', function (): void {
    $server = Server::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $url = $alertSubjectUrl->url($server);

    expect($url)
        ->toBe(route(RouteName::SERVER, $server));
});

test('subject page url is the compass page of a server', function (): void {
    $server = Server::factory()->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $subjectPageUrl = $alertSubjectUrl->subjectPageUrl($server);

    expect($subjectPageUrl)
        ->toBe(route(RouteName::SERVER, $server));
});

test('url is the security alerts page of the repository of a security alert', function (): void {
    $repository = Repository::factory()->create();
    $securityAlert = SecurityAlert::factory()
        ->for($repository)
        ->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $url = $alertSubjectUrl->url($securityAlert);

    expect($url)
        ->toBe(route(RouteName::REPOSITORY_SECURITY_ALERTS, $repository));
});

test('subject page url is the compass page of the repository of a security alert', function (): void {
    $repository = Repository::factory()->create();
    $securityAlert = SecurityAlert::factory()
        ->for($repository)
        ->create();

    $alertSubjectUrl = $this->application()->make(AlertSubjectUrl::class);
    $subjectPageUrl = $alertSubjectUrl->subjectPageUrl($securityAlert);

    expect($subjectPageUrl)
        ->toBe(route(RouteName::REPOSITORY, $repository));
});
