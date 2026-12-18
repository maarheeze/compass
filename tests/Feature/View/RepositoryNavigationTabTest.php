<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Collector\RepositoryFile;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\View\RepositoryNavigationTab;

test('active on is the files tab on a file of the repository', function (): void {
    $request = Request::create(route(RouteName::REPOSITORY_FILE, [fake()->uuid(), fake()->randomElement(RepositoryFile::cases())]));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeRepositoryNavigationTab = RepositoryNavigationTab::activeOn($request);

    expect($activeRepositoryNavigationTab)
        ->toBe(RepositoryNavigationTab::FILES);
});

test('active on is the overview tab on the repository page', function (): void {
    $request = Request::create(route(RouteName::REPOSITORY, fake()->uuid()));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeRepositoryNavigationTab = RepositoryNavigationTab::activeOn($request);

    expect($activeRepositoryNavigationTab)
        ->toBe(RepositoryNavigationTab::OVERVIEW);
});

test('active on is no tab on the dashboard', function (): void {
    $request = Request::create(route(RouteName::DASHBOARD));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $activeRepositoryNavigationTab = RepositoryNavigationTab::activeOn($request);

    expect($activeRepositoryNavigationTab)
        ->toBe(null);
});
