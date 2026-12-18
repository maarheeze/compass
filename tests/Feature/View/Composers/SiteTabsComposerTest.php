<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteEndpointCheck;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Models\SiteScheduledTask;
use Maarheeze\Compass\View\Composers\SiteTabsComposer;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

test('tabs mark the endpoints tab as active on the check history of an endpoint', function (): void {
    $siteReport = SiteReport::factory()->create();
    $request = Request::create(route(RouteName::SITE_ENDPOINT_CHECKS, [$siteReport->site, fake()->slug()]));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $siteTabsComposer = $this->application()->make(SiteTabsComposer::class, ['request' => $request]);
    $siteTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.site-tabs', ['site' => $siteReport->site]);
    $siteTabsComposer->compose($siteTabsView);

    $tabs = Assert::isInstanceOf($siteTabsView->getData()['tabs'], NavigationTabCollection::class);
    expect($tabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::SITE_ENDPOINTS, $siteReport->site));
});

test('endpoints tab counts the reported endpoints and the endpoint paths no longer reported', function (): void {
    $siteReport = SiteReport::factory()->create();
    $reportedSiteEndpointCount = fake()->numberBetween(1, 3);
    SiteEndpoint::factory()
        ->count($reportedSiteEndpointCount)
        ->create(['site_report_id' => $siteReport->id]);
    SiteEndpointCheck::factory()->create(['site_id' => $siteReport->site_id]);

    $siteTabsComposer = $this->application()->make(SiteTabsComposer::class);
    $siteTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.site-tabs', ['site' => $siteReport->site]);
    $siteTabsComposer->compose($siteTabsView);

    $tabs = Assert::isInstanceOf($siteTabsView->getData()['tabs'], NavigationTabCollection::class);
    $endpointsTab = Assert::isInstanceOf($tabs->firstWhere('url', route(RouteName::SITE_ENDPOINTS, $siteReport->site)), NavigationTab::class);
    expect($endpointsTab->count)
        ->toBe($reportedSiteEndpointCount + 1);
});

test('scheduled tasks tab counts the scheduled tasks of the site', function (): void {
    $collectedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $siteReport = SiteReport::factory()->create([
        'status' => SiteReportStatus::OK,
        'scheduler_reported' => true,
        'collected_at' => $collectedAt,
        'scheduler_last_ran_at' => $collectedAt,
        'scheduler_grace_minutes' => fake()->numberBetween(1, 60),
    ]);
    $siteScheduledTaskCount = fake()->numberBetween(1, 3);
    SiteScheduledTask::factory()
        ->count($siteScheduledTaskCount)
        ->create(['site_report_id' => $siteReport->id]);

    $siteTabsComposer = $this->application()->make(SiteTabsComposer::class);
    $siteTabsView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.site-tabs', ['site' => $siteReport->site]);
    $siteTabsComposer->compose($siteTabsView);

    $tabs = Assert::isInstanceOf($siteTabsView->getData()['tabs'], NavigationTabCollection::class);
    $scheduledTasksTab = Assert::isInstanceOf($tabs->firstWhere('url', route(RouteName::SITE_SCHEDULED_TASKS, $siteReport->site)), NavigationTab::class);
    expect($scheduledTasksTab->count)
        ->toBe($siteScheduledTaskCount);
});
