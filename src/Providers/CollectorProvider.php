<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Providers;

use Closure;
use Illuminate\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Drivers\Forge\ForgeClient;
use Maarheeze\Compass\Collector\Drivers\Forge\ForgeDriver;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubClient;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubDriver;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\Issues\IssueTypeMapping;
use Maarheeze\Compass\Collector\JobLock;
use Maarheeze\Compass\Collector\RequestBudgets;
use Maarheeze\Compass\Collector\SiteReports\Client\SiteClient;
use Maarheeze\Compass\Collector\SourceConfig;
use Maarheeze\Compass\Collector\SourceConfigs;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Console\CheckMembershipsCommand;
use Maarheeze\Compass\Console\CheckSiteEndpointsCommand;
use Maarheeze\Compass\Console\CollectCommand;
use Maarheeze\Compass\Console\InspectSitesCommand;
use Maarheeze\Compass\Console\PruneHistoryCommand;

class CollectorProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->commands([
            CheckMembershipsCommand::class,
            CheckSiteEndpointsCommand::class,
            CollectCommand::class,
            InspectSitesCommand::class,
            PruneHistoryCommand::class,
        ]);

        $this->callAfterResolving(SourceDrivers::class, function (SourceDrivers $sourceDrivers): void {
            $sourceDrivers->extend('forge', $this->forgeDriverCreator());
            $sourceDrivers->extend('github', $this->gitHubDriverCreator());
        });
    }

    public function register(): void
    {
        $this->app->singleton(SourceDrivers::class);

        $this->app
            ->when(JobLock::class)
            ->needs('$lockExpiryMinutes')
            ->give(static function (Container $container): int {
                return $container->make(ConfigurationRepository::class)->integer('compass.lock_expiry_minutes');
            });
        $this->app
            ->when(JobLock::class)
            ->needs('$lockRetrySeconds')
            ->give(static function (Container $container): int {
                return $container->make(ConfigurationRepository::class)->integer('compass.lock_retry_seconds');
            });

        $this->app
            ->when(SiteClient::class)
            ->needs('$defaultPath')
            ->giveConfig('compass.client.default_path');

        $this->app
            ->when(SourceConfigs::class)
            ->needs('$sources')
            ->giveConfig('compass.sources');
    }

    /**
     * @return Closure(Container, SourceConfig): ForgeDriver
     */
    private function forgeDriverCreator(): Closure
    {
        return static function (Container $container, SourceConfig $sourceConfig): ForgeDriver {
            return new ForgeDriver(
                $container->make(CollectorLogger::class),
                new ForgeClient(
                    $container->make(HttpFactory::class),
                    $container->make(HttpExchangeLogger::class),
                    $sourceConfig->setting('token'),
                    $container->make(RequestBudgets::class)->forSource($sourceConfig),
                ),
                $sourceConfig->setting('organisation'),
                $sourceConfig->setting('server_pattern'),
            );
        };
    }

    /**
     * @return Closure(Container, SourceConfig): GitHubDriver
     */
    private function gitHubDriverCreator(): Closure
    {
        return static function (Container $container, SourceConfig $sourceConfig): GitHubDriver {
            return new GitHubDriver(
                $container->make(CollectorLogger::class),
                new GitHubClient(
                    $container->make(HttpFactory::class),
                    $container->make(HttpExchangeLogger::class),
                    $sourceConfig->setting('token'),
                    $container->make(RequestBudgets::class)->forSource($sourceConfig),
                ),
                $sourceConfig->setting('organisation'),
                new IssueTypeMapping($sourceConfig),
            );
        };
    }
}
