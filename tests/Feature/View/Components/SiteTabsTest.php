<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Components\SiteTabs;
use Maarheeze\Compass\View\SiteNavigationTab;

test('render renders the site tabs view', function (): void {
    $siteTabs = $this->application()->make(SiteTabs::class, ['site' => Site::factory()->create()]);

    expect($siteTabs->render()->name())
        ->toBe('compass::components.site-tabs');
});

test('active site navigation tab is the tab active on the current page', function (): void {
    $site = Site::factory()->create();
    $request = Request::create(route(RouteName::SITE_ENDPOINTS, $site));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $siteTabs = $this->application()->make(SiteTabs::class, ['site' => $site, 'request' => $request]);

    expect($siteTabs->activeSiteNavigationTab)
        ->toBe(SiteNavigationTab::ENDPOINTS);
});
