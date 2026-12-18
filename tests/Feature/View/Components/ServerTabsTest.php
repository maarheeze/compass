<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\View\Components\ServerTabs;
use Maarheeze\Compass\View\ServerNavigationTab;

test('render renders the server tabs view', function (): void {
    $serverTabs = $this->application()->make(ServerTabs::class, ['server' => Server::factory()->create()]);

    expect($serverTabs->render()->name())
        ->toBe('compass::components.server-tabs');
});

test('active server navigation tab is the tab active on the current page', function (): void {
    $server = Server::factory()->create();
    $request = Request::create(route(RouteName::SERVER_SITES, $server));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $serverTabs = $this->application()->make(ServerTabs::class, ['server' => $server, 'request' => $request]);

    expect($serverTabs->activeServerNavigationTab)
        ->toBe(ServerNavigationTab::SITES);
});
