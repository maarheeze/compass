<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\View\Components\AlertSubjectName;

test('render renders the name of a repository', function (): void {
    $repository = Repository::factory()->create();

    $alertSubjectName = $this->application()->make(AlertSubjectName::class, ['alertSubject' => $repository]);

    expect($alertSubjectName->render()->toHtml())
        ->toBe($repository->name);
});

test('render renders the name of a site', function (): void {
    $site = Site::factory()->create();

    $alertSubjectName = $this->application()->make(AlertSubjectName::class, ['alertSubject' => $site]);

    expect($alertSubjectName->render()->toHtml())
        ->toBe($site->name);
});

test('render renders the site name followed by the path of a site endpoint', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();

    $alertSubjectName = $this->application()->make(AlertSubjectName::class, ['alertSubject' => $siteEndpoint]);

    expect($alertSubjectName->render()->toHtml())
        ->toBe(sprintf('%s%s', $siteEndpoint->siteReport->site->name, $siteEndpoint->path->toString()));
});

test('render renders the site name of a site report', function (): void {
    $siteReport = SiteReport::factory()->create();

    $alertSubjectName = $this->application()->make(AlertSubjectName::class, ['alertSubject' => $siteReport]);

    expect($alertSubjectName->render()->toHtml())
        ->toBe($siteReport->site->name);
});

test('plain text is the name without html entities', function (): void {
    $repository = Repository::factory()->create(['name' => sprintf('%s & %s', fake()->word(), fake()->word())]);

    $alertSubjectName = $this->application()->make(AlertSubjectName::class, ['alertSubject' => $repository]);

    expect($alertSubjectName->plainText())
        ->toBe($repository->name);
});
