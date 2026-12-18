<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\View\OperationNavigationTab;

test('active on is the failed jobs tab on the failed jobs page', function (): void {
    $request = Request::create(route(RouteName::FAILED_JOBS));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeOperationNavigationTab = OperationNavigationTab::activeOn($request);

    expect($activeOperationNavigationTab)
        ->toBe(OperationNavigationTab::FAILED_JOBS);
});

test('active on is the runs tab on the runs page', function (): void {
    $request = Request::create(route(RouteName::RUNS));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeOperationNavigationTab = OperationNavigationTab::activeOn($request);

    expect($activeOperationNavigationTab)
        ->toBe(OperationNavigationTab::RUNS);
});

test('active on is no tab on a page of the collected data', function (): void {
    $request = Request::create(route(RouteName::DASHBOARD));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeOperationNavigationTab = OperationNavigationTab::activeOn($request);

    expect($activeOperationNavigationTab)
        ->toBe(null);
});
