<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Components\ServerTabs;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

test('tabs mark the tab of the current page as the only active one', function (): void {
    $server = Server::factory()->create();
    $request = Request::create(route(RouteName::SERVER_SITES, $server));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $serverTabs = $this->application()->make(ServerTabs::class, [
        'request' => $request,
        'server' => $server,
    ]);

    expect($serverTabs->tabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::SERVER_SITES, $server));
});

test('tabs count the rows of the server on their page', function (): void {
    $server = Server::factory()->create();
    $alertCount = fake()->numberBetween(1, 3);
    Alert::factory()
        ->count($alertCount)
        ->active()
        ->for($server, 'subject')
        ->create();
    $siteCount = fake()->numberBetween(1, 3);
    Site::factory()
        ->count($siteCount)
        ->create(['server_id' => $server->id]);

    $serverTabs = $this->application()->make(ServerTabs::class, ['server' => $server]);

    expect($serverTabs->tabs->pluck('count')->all())
        ->toBe([$alertCount, $siteCount]);
});

test('overview tab leaves out the alerts of the server that are marked done', function (): void {
    $server = Server::factory()->create();
    Alert::factory()
        ->done()
        ->for($server, 'subject')
        ->create();

    $serverTabs = $this->application()->make(ServerTabs::class, ['server' => $server]);

    $overviewTab = Assert::isInstanceOf($serverTabs->tabs->firstWhere('url', route(RouteName::SERVER, $server)), NavigationTab::class);
    expect($overviewTab->count)
        ->toBe(0);
});
