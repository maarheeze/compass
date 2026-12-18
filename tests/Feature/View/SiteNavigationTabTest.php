<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\View\SiteNavigationTab;

test('active on is the endpoints tab on the check history of an endpoint', function (): void {
    $request = Request::create(route(RouteName::SITE_ENDPOINT_CHECKS, [fake()->uuid(), fake()->slug()]));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeSiteNavigationTab = SiteNavigationTab::activeOn($request);

    expect($activeSiteNavigationTab)
        ->toBe(SiteNavigationTab::ENDPOINTS);
});

test('active on is the scheduled tasks tab on the scheduled tasks page', function (): void {
    $request = Request::create(route(RouteName::SITE_SCHEDULED_TASKS, fake()->uuid()));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeSiteNavigationTab = SiteNavigationTab::activeOn($request);

    expect($activeSiteNavigationTab)
        ->toBe(SiteNavigationTab::SCHEDULED_TASKS);
});

test('active on is no tab on the dashboard', function (): void {
    $request = Request::create(route(RouteName::DASHBOARD));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeSiteNavigationTab = SiteNavigationTab::activeOn($request);

    expect($activeSiteNavigationTab)
        ->toBe(null);
});
