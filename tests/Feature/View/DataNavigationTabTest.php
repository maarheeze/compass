<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\View\DataNavigationTab;

test('active on is the sites tab on the check history of an endpoint', function (): void {
    $request = Request::create(route(RouteName::SITE_ENDPOINT_CHECKS, [fake()->uuid(), fake()->slug()]));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeDataNavigationTab = DataNavigationTab::activeOn($request);

    expect($activeDataNavigationTab)
        ->toBe(DataNavigationTab::SITES);
});

test('active on is the repositories tab on an npm package page', function (): void {
    $request = Request::create(route(RouteName::NPM_PACKAGE, sprintf('@%s/%s', fake()->slug(), fake()->slug())));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeDataNavigationTab = DataNavigationTab::activeOn($request);

    expect($activeDataNavigationTab)
        ->toBe(DataNavigationTab::REPOSITORIES);
});

test('active on is the servers tab on a server page', function (): void {
    $request = Request::create(route(RouteName::SERVER, fake()->uuid()));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeDataNavigationTab = DataNavigationTab::activeOn($request);

    expect($activeDataNavigationTab)
        ->toBe(DataNavigationTab::SERVERS);
});

test('active on is no tab on the runs page', function (): void {
    $request = Request::create(route(RouteName::RUNS));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeDataNavigationTab = DataNavigationTab::activeOn($request);

    expect($activeDataNavigationTab)
        ->toBe(null);
});
