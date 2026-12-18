<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\Components\RepositoryTabs;
use Maarheeze\Compass\View\RepositoryNavigationTab;

test('render renders the repository tabs view', function (): void {
    $repositoryTabs = $this->application()->make(RepositoryTabs::class, ['repository' => Repository::factory()->create()]);

    expect($repositoryTabs->render()->name())
        ->toBe('compass::components.repository-tabs');
});

test('active repository navigation tab is the tab active on the current page', function (): void {
    $repository = Repository::factory()->create();
    $request = Request::create(route(RouteName::REPOSITORY_FILES, $repository));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $repositoryTabs = $this->application()->make(RepositoryTabs::class, ['repository' => $repository, 'request' => $request]);

    expect($repositoryTabs->activeRepositoryNavigationTab)
        ->toBe(RepositoryNavigationTab::FILES);
});
