<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\View\Components\AlertIcon;

test('should render for a subject with an alert that is not done', function (): void {
    $repository = Repository::factory()->create();
    Alert::factory()
        ->composerProjectWithoutLock()
        ->active()
        ->for($repository, 'subject')
        ->create();

    $alertIcon = $this->application()->make(AlertIcon::class, ['alertSubject' => $repository]);

    expect($alertIcon->shouldRender())
        ->toBeTrue();
});

test('should render for a site with an alert of its report that is not done', function (): void {
    $siteReport = SiteReport::factory()->create();
    Alert::factory()
        ->siteDebugEnabled()
        ->active()
        ->for($siteReport, 'subject')
        ->create();

    $alertIcon = $this->application()->make(AlertIcon::class, ['alertSubject' => $siteReport->site]);

    expect($alertIcon->shouldRender())
        ->toBeTrue();
});

test('should not render for a subject with only done alerts', function (): void {
    $repository = Repository::factory()->create();
    Alert::factory()
        ->composerProjectWithoutLock()
        ->done()
        ->for($repository, 'subject')
        ->create();

    $alertIcon = $this->application()->make(AlertIcon::class, ['alertSubject' => $repository]);

    expect($alertIcon->shouldRender())
        ->toBeFalse();
});

test('alert level counts count the alerts of the subject that are not muted', function (): void {
    $repository = Repository::factory()->create();
    Alert::factory()
        ->composerProjectWithoutLock()
        ->active()
        ->for($repository, 'subject')
        ->create();
    Alert::factory()
        ->repositoryMissing()
        ->active()
        ->muted()
        ->for($repository, 'subject')
        ->create();

    $alertIcon = $this->application()->make(AlertIcon::class, ['alertSubject' => $repository]);

    expect($alertIcon->alertLevelCounts->sole()->count)
        ->toBe(1);
});

test('alert level counts are empty for a subject with only muted alerts', function (): void {
    $repository = Repository::factory()->create();
    Alert::factory()
        ->composerProjectWithoutLock()
        ->active()
        ->muted()
        ->for($repository, 'subject')
        ->create();

    $alertIcon = $this->application()->make(AlertIcon::class, ['alertSubject' => $repository]);

    expect($alertIcon->alertLevelCounts)
        ->toBeEmpty();
});

test('render renders the alert icon view', function (): void {
    $alertIcon = $this->application()->make(AlertIcon::class, ['alertSubject' => Repository::factory()->create()]);

    expect($alertIcon->render()->name())
        ->toBe('compass::components.alert-icon');
});
