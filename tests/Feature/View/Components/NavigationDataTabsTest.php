<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\View\Components\NavigationDataTabs;
use Maarheeze\Compass\View\DataNavigationTab;

test('render renders the navigation data tabs view', function (): void {
    $navigationDataTabs = $this->application()->make(NavigationDataTabs::class);

    expect($navigationDataTabs->render()->name())
        ->toBe('compass::components.navigation-data-tabs');
});

test('active data navigation tab is the tab active on the current page', function (): void {
    $request = Request::create(route(RouteName::SITES));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $navigationDataTabs = $this->application()->make(NavigationDataTabs::class, ['request' => $request]);

    expect($navigationDataTabs->activeDataNavigationTab)
        ->toBe(DataNavigationTab::SITES);
});
