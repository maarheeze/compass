<?php

declare(strict_types=1);

namespace Maarheeze\Compass;

use Carbon\FactoryImmutable;
use Composer\InstalledVersions;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Maarheeze\Compass\Alerts\Listeners\BroadcastAlertHistoryEntry;
use Maarheeze\Compass\Broadcasting\CompassChannel;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Events\RunSaved;
use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\Collector\Listeners\BroadcastRunStatus;
use Maarheeze\Compass\Collector\QueueNames;
use Maarheeze\Compass\Collector\SiteEndpoint\EndpointPath;
use Maarheeze\Compass\Http\EndpointPathRouteParameter;
use Maarheeze\Compass\Http\ErrorPageRenderer;
use Maarheeze\Compass\Http\FailedJobRouteParameter;
use Maarheeze\Compass\Http\IssueTypeOrder;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Providers\AlertProvider;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\Providers\CollectorProvider;
use Maarheeze\Compass\Providers\ScheduleProvider;
use Maarheeze\Compass\View\Components\Footer;
use Maarheeze\Compass\View\Composers\NavigationAlertButtonComposer;
use Maarheeze\Compass\View\Composers\NavigationComposer;
use Maarheeze\Compass\View\Composers\NavigationDataTabsComposer;
use Maarheeze\Compass\View\Composers\NavigationOperationTabsComposer;
use Maarheeze\Compass\View\Composers\RepositoryFileTabsComposer;
use Maarheeze\Compass\View\Composers\RepositoryTabsComposer;
use Maarheeze\Compass\View\Composers\ServerTabsComposer;
use Maarheeze\Compass\View\Composers\SiteClientKeyNoticeComposer;
use Maarheeze\Compass\View\Composers\SiteSchedulerFactComposer;
use Maarheeze\Compass\View\Composers\SiteTabsComposer;
use Maarheeze\Compass\View\Composers\ToastStackComposer;
use Psr\Clock\ClockInterface;
use Throwable;
use Webmozart\Assert\Assert;

use function config_path;
use function sprintf;

class CompassServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/compass.php', 'compass');

        $this->app->bindIf(ClockInterface::class, FactoryImmutable::class);

        $this->app
            ->when(CollectorLogger::class)
            ->needs('$channel')
            ->giveConfig('compass.log_channel');

        $this->app
            ->when([BroadcastAlertHistoryEntry::class, BroadcastRunStatus::class])
            ->needs('$broadcastQueue')
            ->giveConfig('compass.broadcast_queue');

        $this->app
            ->when(QueueNames::class)
            ->needs('$highQueue')
            ->giveConfig('compass.high_queue');

        $this->app
            ->when(QueueNames::class)
            ->needs('$lowQueue')
            ->giveConfig('compass.low_queue');

        $this->app
            ->when(Footer::class)
            ->needs('$compassVersion')
            ->give(static function (): string {
                return Assert::string(InstalledVersions::getPrettyVersion('maarheeze/compass'));
            });

        $this->app
            ->when(Footer::class)
            ->needs('$organisation')
            ->giveConfig('compass.authentication.github.organisation');

        $this->app->bind(IssueTypeOrder::class, static function (Container $container): IssueTypeOrder {
            $configuredIssueTypes = $container->make(ConfigurationRepository::class)->array('compass.issue_type_order');
            $issueTypes = [];

            foreach ($configuredIssueTypes as $configuredIssueType) {
                $issueTypes[] = Assert::isInstanceOf($configuredIssueType, IssueType::class);
            }

            return new IssueTypeOrder($issueTypes);
        });

        $this->app->bind(ItemsPerPage::class, static function (Container $container): ItemsPerPage {
            return new ItemsPerPage($container->make(ConfigurationRepository::class)->integer('compass.items_per_page'));
        });

        $this->app->register(AlertProvider::class);
        $this->app->register(AuthenticationProvider::class);
        $this->app->register(CollectorProvider::class);
        $this->app->register(ScheduleProvider::class);
    }

    public function boot(
        BroadcastManager $broadcastManager,
        ConfigurationRepository $configuration,
        Dispatcher $events,
        EndpointPathRouteParameter $endpointPathRouteParameter,
        ErrorPageRenderer $errorPageRenderer,
        RateLimiter $rateLimiter,
        Router $router,
        ViewFactory $viewFactory,
    ): void {
        $events->listen(RunSaved::class, BroadcastRunStatus::class);

        Run::saved(static function (Run $run) use ($events): void {
            $events->dispatch(new RunSaved($run));
        });

        Assert::isInstanceOf($broadcastManager->connection(), Broadcaster::class)->channel(
            CompassChannel::NAME,
            CompassChannel::class,
            ['guards' => [AuthenticationProvider::GUARD]],
        );

        $router->bind('endpointPath', static function (string $routeParameter) use ($endpointPathRouteParameter): EndpointPath {
            return $endpointPathRouteParameter->decode($routeParameter);
        });
        $router->bind('failedJob', sprintf('%s@failedJob', FailedJobRouteParameter::class));

        $this->callAfterResolving(Handler::class, static function (Handler $handler) use ($errorPageRenderer): void {
            $handler->renderable(static function (Throwable $throwable, Request $request) use ($errorPageRenderer): ?Response {
                return $errorPageRenderer->response($throwable, $request);
            });
        });

        $rateLimiter->for(RouteName::API_CLIENT, static function (Request $request) use ($configuration): Limit {
            $inspectionRequestsPerMinute = $configuration->integer('compass.inspection_requests_per_minute');

            return Limit::perMinute($inspectionRequestsPerMinute)->by($request->ip());
        });

        $this->loadTranslationsFrom(sprintf('%s/../lang', __DIR__), 'compass');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'compass');
        $viewFactory->composer('compass::components.navigation', NavigationComposer::class);
        $viewFactory->composer('compass::components.navigation-alert-button', NavigationAlertButtonComposer::class);
        $viewFactory->composer('compass::components.navigation-data-tabs', NavigationDataTabsComposer::class);
        $viewFactory->composer('compass::components.navigation-operation-tabs', NavigationOperationTabsComposer::class);
        $viewFactory->composer('compass::components.repository-file-tabs', RepositoryFileTabsComposer::class);
        $viewFactory->composer('compass::components.repository-tabs', RepositoryTabsComposer::class);
        $viewFactory->composer('compass::components.server-tabs', ServerTabsComposer::class);
        $viewFactory->composer('compass::components.site-client-key-notice', SiteClientKeyNoticeComposer::class);
        $viewFactory->composer('compass::components.site-scheduler-fact', SiteSchedulerFactComposer::class);
        $viewFactory->composer('compass::components.site-tabs', SiteTabsComposer::class);
        $viewFactory->composer('compass::components.toast-stack', ToastStackComposer::class);
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        Relation::morphMap([
            'repository' => Repository::class,
            'security-alert' => SecurityAlert::class,
            'server' => Server::class,
            'server-monitor' => ServerMonitor::class,
            'site' => Site::class,
            'site-endpoint' => SiteEndpoint::class,
            'site-report' => SiteReport::class,
        ]);

        Blade::anonymousComponentPath(__DIR__ . '/../resources/views/components', 'compass');
        Blade::componentNamespace('Maarheeze\\Compass\\View\\Components', 'compass');

        $this->publishes([
            __DIR__ . '/../config/compass.php' => config_path('compass.php'),
        ], 'compass-config');
    }
}
