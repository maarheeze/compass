<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Http\Request;
use Illuminate\Queue\Failed\DatabaseUuidFailedJobProvider;
use Illuminate\Queue\Failed\FileFailedJobProvider;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Maarheeze\Compass\Broadcasting\CompassChannel;
use Maarheeze\Compass\Collections\AlertLevelCountCollection;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\Composers\NavigationComposer;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

test('user is the signed in user', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user, AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $navigationUser = Assert::isInstanceOf($navigationView->getData()['user'], User::class);
    expect($navigationUser->is($user))
        ->toBeTrue();
});

test('channel name is the name of the compass channel', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['channelName'])
        ->toBe(CompassChannel::NAME);
});

test('data tabs mark the tab of the current page as the only active one', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $request = Request::create(route(RouteName::SITE_ENDPOINT_CHECKS, [fake()->uuid(), fake()->slug()]));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $navigationComposer = $this->application()->make(NavigationComposer::class, ['request' => $request]);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $dataTabs = Assert::isInstanceOf($navigationView->getData()['dataTabs'], NavigationTabCollection::class);
    expect($dataTabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::SITES));
});

test('data tabs mark the repositories tab as active on an npm package page', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $request = Request::create(route(RouteName::NPM_PACKAGE, sprintf('@%s/%s', fake()->slug(), fake()->slug())));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $navigationComposer = $this->application()->make(NavigationComposer::class, ['request' => $request]);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $dataTabs = Assert::isInstanceOf($navigationView->getData()['dataTabs'], NavigationTabCollection::class);
    expect($dataTabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::REPOSITORIES));
});

test('data tabs mark the servers tab as active on a server page', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $request = Request::create(route(RouteName::SERVER, fake()->uuid()));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $navigationComposer = $this->application()->make(NavigationComposer::class, ['request' => $request]);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $dataTabs = Assert::isInstanceOf($navigationView->getData()['dataTabs'], NavigationTabCollection::class);
    expect($dataTabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::SERVERS));
});

test('data tabs label each tab with its translated label', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $dataTabs = Assert::isInstanceOf($navigationView->getData()['dataTabs'], NavigationTabCollection::class);
    expect($dataTabs->pluck('label')->all())
        ->toBe(['Dashboard', 'Repositories', 'Issues', 'Pull requests', 'Sites', 'Servers']);
});

test('data tabs count the rows of their page', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $repositoryCount = fake()->numberBetween(1, 3);
    Repository::factory()
        ->count($repositoryCount)
        ->create();
    $issueCount = fake()->numberBetween(1, 3);
    Issue::factory()
        ->count($issueCount)
        ->create(['repository_id' => null]);
    $pullRequestCount = fake()->numberBetween(1, 3);
    PullRequest::factory()
        ->count($pullRequestCount)
        ->create(['repository_id' => null]);
    $server = Server::factory()->create();
    $siteCount = fake()->numberBetween(1, 3);
    Site::factory()
        ->count($siteCount)
        ->create(['server_id' => $server->id]);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $dataTabs = Assert::isInstanceOf($navigationView->getData()['dataTabs'], NavigationTabCollection::class);
    expect($dataTabs->pluck('count')->all())
        ->toBe([null, $repositoryCount, $issueCount, $pullRequestCount, $siteCount, 1]);
});

test('dashboard tab has no count', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    Alert::factory()
        ->active()
        ->create();

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $dataTabs = Assert::isInstanceOf($navigationView->getData()['dataTabs'], NavigationTabCollection::class);
    $firstDataTab = Assert::isInstanceOf($dataTabs->first(), NavigationTab::class);
    expect($firstDataTab->count)
        ->toBeNull();
});

test('runs tab has no count', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $operationTabs = Assert::isInstanceOf($navigationView->getData()['operationTabs'], NavigationTabCollection::class);
    $runsTab = Assert::isInstanceOf($operationTabs->firstWhere('url', route(RouteName::RUNS)), NavigationTab::class);
    expect($runsTab->count)
        ->toBeNull();
});

test('failed jobs tab counts the failed jobs of compass kept in the database', function (): void {
    $this->loadLaravelMigrations();
    $databaseUuidFailedJobProvider = new DatabaseUuidFailedJobProvider(
        $this->application()->make(ConnectionResolverInterface::class),
        $this->application()
            ->make(ConnectionResolverInterface::class)
            ->getDefaultConnection(),
        'failed_jobs',
    );
    $this->application()->instance('queue.failer', $databaseUuidFailedJobProvider);
    $failedJobCount = fake()->numberBetween(1, 5);

    for ($failedJobNumber = 0; $failedJobNumber < $failedJobCount; $failedJobNumber++) {
        $databaseUuidFailedJobProvider->log(
            fake()->word(),
            fake()->word(),
            json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
            new RuntimeException(fake()->sentence()),
        );
    }

    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $operationTabs = Assert::isInstanceOf($navigationView->getData()['operationTabs'], NavigationTabCollection::class);
    $failedJobsTab = Assert::isInstanceOf($operationTabs->firstWhere('url', route(RouteName::FAILED_JOBS)), NavigationTab::class);
    expect($failedJobsTab->count)
        ->toBe($failedJobCount);
});

test('failed jobs tab has no count for failed jobs kept in a file', function (): void {
    $fileFailedJobProvider = new FileFailedJobProvider(sprintf('%s/%s.json', sys_get_temp_dir(), fake()->uuid()));
    $this->application()->instance('queue.failer', $fileFailedJobProvider);
    $fileFailedJobProvider->log(
        fake()->word(),
        fake()->word(),
        json_encode(['uuid' => fake()->uuid(), 'displayName' => InspectSite::class], JSON_THROW_ON_ERROR),
        new RuntimeException(fake()->sentence()),
    );
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $operationTabs = Assert::isInstanceOf($navigationView->getData()['operationTabs'], NavigationTabCollection::class);
    $failedJobsTab = Assert::isInstanceOf($operationTabs->firstWhere('url', route(RouteName::FAILED_JOBS)), NavigationTab::class);
    expect($failedJobsTab->count)
        ->toBeNull();
});

test('failed jobs tab has no count without failed jobs of compass', function (): void {
    $this->loadLaravelMigrations();
    $this->application()->instance('queue.failer', new DatabaseUuidFailedJobProvider(
        $this->application()->make(ConnectionResolverInterface::class),
        $this->application()
            ->make(ConnectionResolverInterface::class)
            ->getDefaultConnection(),
        'failed_jobs',
    ));
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $operationTabs = Assert::isInstanceOf($navigationView->getData()['operationTabs'], NavigationTabCollection::class);
    $failedJobsTab = Assert::isInstanceOf($operationTabs->firstWhere('url', route(RouteName::FAILED_JOBS)), NavigationTab::class);
    expect($failedJobsTab->count)
        ->toBeNull();
});

test('operation tabs mark the failed jobs tab as active on the failed jobs page', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $request = Request::create(route(RouteName::FAILED_JOBS));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $navigationComposer = $this->application()->make(NavigationComposer::class, ['request' => $request]);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $operationTabs = Assert::isInstanceOf($navigationView->getData()['operationTabs'], NavigationTabCollection::class);
    expect($operationTabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::FAILED_JOBS));
});

test('operation tabs mark the runs tab as active on the runs page', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $request = Request::create(route(RouteName::RUNS));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $navigationComposer = $this->application()->make(NavigationComposer::class, ['request' => $request]);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $operationTabs = Assert::isInstanceOf($navigationView->getData()['operationTabs'], NavigationTabCollection::class);
    expect($operationTabs->where('isActive', true)->sole()->url)
        ->toBe(route(RouteName::RUNS));
});

test('operation tabs label each tab with its translated label', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $operationTabs = Assert::isInstanceOf($navigationView->getData()['operationTabs'], NavigationTabCollection::class);
    expect($operationTabs->pluck('label')->all())
        ->toBe(['Failed jobs', 'Runs']);
});

test('operation tabs have no active tab on a page of the collected data', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $request = Request::create(route(RouteName::DASHBOARD));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $navigationComposer = $this->application()->make(NavigationComposer::class, ['request' => $request]);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $operationTabs = Assert::isInstanceOf($navigationView->getData()['operationTabs'], NavigationTabCollection::class);
    expect($operationTabs->where('isActive', true))
        ->toBeEmpty();
});

test('data tabs have no active tab on the runs page', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $request = Request::create(route(RouteName::RUNS));
    $request->setRouteResolver(function () use ($request): Route {
        return $this->application()
            ->make(Router::class)
            ->getRoutes()
            ->match($request);
    });

    $navigationComposer = $this->application()->make(NavigationComposer::class, ['request' => $request]);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $dataTabs = Assert::isInstanceOf($navigationView->getData()['dataTabs'], NavigationTabCollection::class);
    expect($dataTabs->where('isActive', true))
        ->toBeEmpty();
});

test('dashboard url is the url of the dashboard', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['dashboardUrl'])
        ->toBe(route(RouteName::DASHBOARD));
});

test('has alerts is true with an alert that is not done', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    Alert::factory()
        ->active()
        ->create();

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['hasAlerts'])
        ->toBeTrue();
});

test('has alerts is false with only a done alert', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    Alert::factory()
        ->done()
        ->create();

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['hasAlerts'])
        ->toBeFalse();
});

test('has alerts is false without an alert', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['hasAlerts'])
        ->toBeFalse();
});

test('alert level counts count the alerts that are not muted', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    Alert::factory()
        ->siteEndpointDown()
        ->active()
        ->create();
    Alert::factory()
        ->siteBehind()
        ->active()
        ->muted()
        ->create();

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $alertLevelCounts = Assert::isInstanceOf($navigationView->getData()['alertLevelCounts'], AlertLevelCountCollection::class);
    expect($alertLevelCounts->sole()->count)
        ->toBe(1);
});

test('alert level counts are empty with only a muted alert', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    Alert::factory()
        ->active()
        ->muted()
        ->create();

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    $alertLevelCounts = Assert::isInstanceOf($navigationView->getData()['alertLevelCounts'], AlertLevelCountCollection::class);
    expect($alertLevelCounts)
        ->toBeEmpty();
});

test('logout url is the url of the logout', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['logoutUrl'])
        ->toBe(route(RouteName::LOGOUT));
});

test('settings url is the url of the settings', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $navigationComposer = $this->application()->make(NavigationComposer::class);
    $navigationView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.navigation');
    $navigationComposer->compose($navigationView);

    expect($navigationView->getData()['settingsUrl'])
        ->toBe(route(RouteName::SETTINGS_EDIT));
});
