<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\View\ServerNavigationTab;

test('active on is the sites tab on the sites of the server', function (): void {
    $request = Request::create(route(RouteName::SERVER_SITES, fake()->uuid()));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeServerNavigationTab = ServerNavigationTab::activeOn($request);

    expect($activeServerNavigationTab)
        ->toBe(ServerNavigationTab::SITES);
});

test('active on is no tab on the dashboard', function (): void {
    $request = Request::create(route(RouteName::DASHBOARD));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeServerNavigationTab = ServerNavigationTab::activeOn($request);

    expect($activeServerNavigationTab)
        ->toBe(null);
});
