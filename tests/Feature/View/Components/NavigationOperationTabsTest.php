<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\View\Components\NavigationOperationTabs;
use Maarheeze\Compass\View\OperationNavigationTab;

test('render renders the navigation operation tabs view', function (): void {
    $navigationOperationTabs = $this->application()->make(NavigationOperationTabs::class);

    expect($navigationOperationTabs->render()->name())
        ->toBe('compass::components.navigation-operation-tabs');
});

test('active operation navigation tab is the tab active on the current page', function (): void {
    $request = Request::create(route(RouteName::RUNS));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $navigationOperationTabs = $this->application()->make(NavigationOperationTabs::class, ['request' => $request]);

    expect($navigationOperationTabs->activeOperationNavigationTab)
        ->toBe(OperationNavigationTab::RUNS);
});
