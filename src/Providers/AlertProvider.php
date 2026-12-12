<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Providers;

use Illuminate\Contracts\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\Events\AlertHistoryEntryCreated;
use Maarheeze\Compass\Alerts\Events\AlertOpened;
use Maarheeze\Compass\Alerts\Listeners\BroadcastAlertHistoryEntry;
use Maarheeze\Compass\Alerts\Listeners\Composer\EvaluateComposerMinimumStability;
use Maarheeze\Compass\Alerts\Listeners\Composer\EvaluateComposerWarningOnComposerJsonChanged;
use Maarheeze\Compass\Alerts\Listeners\Composer\EvaluateComposerWarningOnComposerLockChanged;
use Maarheeze\Compass\Alerts\Listeners\Composer\EvaluatePhpConstraintOnComposerJsonChanged;
use Maarheeze\Compass\Alerts\Listeners\Composer\EvaluatePhpConstraintOnSitesCollected;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotCoverageOnComposerJsonChanged;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotCoverageOnComposerLockChanged;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotCoverageOnDependabotYmlChanged;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotCoverageOnPackageJsonChanged;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotCoverageOnPackageLockChanged;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotRulesOnComposerJsonChanged;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotRulesOnComposerLockChanged;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotRulesOnDependabotYmlChanged;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotRulesOnPackageJsonChanged;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotRulesOnPackageLockChanged;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotRulesOnRepositoriesCollected;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotSecurityUpdatesOff;
use Maarheeze\Compass\Alerts\Listeners\Dependabot\EvaluateDependabotUpdateFailed;
use Maarheeze\Compass\Alerts\Listeners\Npm\EvaluateNpmWarningOnPackageJsonChanged;
use Maarheeze\Compass\Alerts\Listeners\Npm\EvaluateNpmWarningOnPackageLockChanged;
use Maarheeze\Compass\Alerts\Listeners\PostAlertToSlack;
use Maarheeze\Compass\Alerts\Listeners\Repository\EvaluateRepositoryMissingOnRepositoriesCollected;
use Maarheeze\Compass\Alerts\Listeners\Repository\EvaluateRepositoryMissingOnRepositoryMissingIgnored;
use Maarheeze\Compass\Alerts\Listeners\SendAlertNotifications;
use Maarheeze\Compass\Alerts\Listeners\Server\EvaluateServerMonitorAlertOnServerMonitorsCollected;
use Maarheeze\Compass\Alerts\Listeners\Server\EvaluateServerMonitorMissingOnServerMonitorsCollected;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteBehindOnRepositoriesCollected;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteBehindOnSitesCollected;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteDeploymentFailed;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteDeploymentOverdue;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteMissingOnSiteMissingIgnored;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteMissingOnSitesCollected;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteQueueWorkerNotRunningOnSiteInspected;
use Maarheeze\Compass\Alerts\Listeners\Site\EvaluateSiteQueueWorkerNotRunningOnSiteProcessesCollected;
use Maarheeze\Compass\Alerts\Listeners\SiteEndpoint\EvaluateSiteEndpointDown;
use Maarheeze\Compass\Alerts\Listeners\SiteReport\EvaluateSiteDebugEnabled;
use Maarheeze\Compass\Alerts\Listeners\SiteReport\EvaluateSiteLogEntries;
use Maarheeze\Compass\Alerts\Listeners\SiteReport\EvaluateSiteNotInProduction;
use Maarheeze\Compass\Alerts\Listeners\SiteReport\EvaluateSiteOnForgeDomain;
use Maarheeze\Compass\Alerts\Listeners\SiteReport\EvaluateSiteReportIncorrect;
use Maarheeze\Compass\Alerts\Listeners\SiteReport\EvaluateSiteReportUnauthorised;
use Maarheeze\Compass\Alerts\Listeners\SiteReport\EvaluateSiteSchedulerNotRunning;
use Maarheeze\Compass\Alerts\SiteBehindEvaluator;
use Maarheeze\Compass\Alerts\Types\ComposerLibraryWithLock;
use Maarheeze\Compass\Alerts\Types\ComposerMinimumStabilityUnstable;
use Maarheeze\Compass\Alerts\Types\ComposerPhpConstraintBelowSites;
use Maarheeze\Compass\Alerts\Types\ComposerProjectWithoutLock;
use Maarheeze\Compass\Alerts\Types\ComposerTypeMissing;
use Maarheeze\Compass\Alerts\Types\ComposerTypeUnknown;
use Maarheeze\Compass\Alerts\Types\DependabotComposerConfigDiffers;
use Maarheeze\Compass\Alerts\Types\DependabotComposerMissing;
use Maarheeze\Compass\Alerts\Types\DependabotNpmConfigDiffers;
use Maarheeze\Compass\Alerts\Types\DependabotNpmMissing;
use Maarheeze\Compass\Alerts\Types\DependabotSecurityUpdatesOff;
use Maarheeze\Compass\Alerts\Types\DependabotUpdateFailed;
use Maarheeze\Compass\Alerts\Types\NpmWithoutLock;
use Maarheeze\Compass\Alerts\Types\RepositoryMissing;
use Maarheeze\Compass\Alerts\Types\ServerMonitorAlert;
use Maarheeze\Compass\Alerts\Types\ServerMonitorMissing;
use Maarheeze\Compass\Alerts\Types\SiteBehind;
use Maarheeze\Compass\Alerts\Types\SiteDebugEnabled;
use Maarheeze\Compass\Alerts\Types\SiteDeploymentFailed;
use Maarheeze\Compass\Alerts\Types\SiteDeploymentOverdue;
use Maarheeze\Compass\Alerts\Types\SiteEndpointDown;
use Maarheeze\Compass\Alerts\Types\SiteLogEntryCritical;
use Maarheeze\Compass\Alerts\Types\SiteLogEntryNotice;
use Maarheeze\Compass\Alerts\Types\SiteLogEntryWarning;
use Maarheeze\Compass\Alerts\Types\SiteMissing;
use Maarheeze\Compass\Alerts\Types\SiteNotInProduction;
use Maarheeze\Compass\Alerts\Types\SiteOnForgeDomain;
use Maarheeze\Compass\Alerts\Types\SiteQueueWorkerNotRunning;
use Maarheeze\Compass\Alerts\Types\SiteReportIncorrect;
use Maarheeze\Compass\Alerts\Types\SiteReportUnauthorised;
use Maarheeze\Compass\Alerts\Types\SiteSchedulerNotRunning;
use Maarheeze\Compass\Collector\Events\ComposerJsonChanged;
use Maarheeze\Compass\Collector\Events\ComposerLockChanged;
use Maarheeze\Compass\Collector\Events\DependabotSecurityUpdatesCollected;
use Maarheeze\Compass\Collector\Events\DependabotYmlChanged;
use Maarheeze\Compass\Collector\Events\PackageJsonChanged;
use Maarheeze\Compass\Collector\Events\PackageLockChanged;
use Maarheeze\Compass\Collector\Events\RepositoriesCollected;
use Maarheeze\Compass\Collector\Events\RepositoryMissingIgnored;
use Maarheeze\Compass\Collector\Events\ServerMonitorsCollected;
use Maarheeze\Compass\Collector\Events\SiteEndpointChecked;
use Maarheeze\Compass\Collector\Events\SiteInspected;
use Maarheeze\Compass\Collector\Events\SiteLogEntryFound;
use Maarheeze\Compass\Collector\Events\SiteMissingIgnored;
use Maarheeze\Compass\Collector\Events\SiteProcessesCollected;
use Maarheeze\Compass\Collector\Events\SitesCollected;
use Maarheeze\Compass\Collector\Events\WorkflowRunsFailed;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Maarheeze\Compass\Models\Scopes\RegisteredAlertTypes;

class AlertProvider extends ServiceProvider
{
    public function boot(AlertTypes $alertTypes, ConfigurationRepository $configuration, Dispatcher $events): void
    {
        $alertTypes->register(new RepositoryMissing());
        $alertTypes->register(new ComposerLibraryWithLock());
        $alertTypes->register(new ComposerMinimumStabilityUnstable());
        $alertTypes->register(new ComposerPhpConstraintBelowSites());
        $alertTypes->register(new ComposerProjectWithoutLock());
        $alertTypes->register(new ComposerTypeMissing());
        $alertTypes->register(new ComposerTypeUnknown());
        $alertTypes->register(new DependabotComposerMissing());
        $alertTypes->register(new DependabotNpmMissing());
        $alertTypes->register(new DependabotUpdateFailed());
        $alertTypes->register(new DependabotSecurityUpdatesOff());
        $alertTypes->register(new DependabotComposerConfigDiffers());
        $alertTypes->register(new DependabotNpmConfigDiffers());
        $alertTypes->register(new NpmWithoutLock());
        $alertTypes->register(new SiteEndpointDown());
        $alertTypes->register(new SiteBehind());
        $alertTypes->register(new SiteDeploymentFailed());
        $alertTypes->register(new SiteDeploymentOverdue());
        $alertTypes->register(new SiteMissing());
        $alertTypes->register(new SiteQueueWorkerNotRunning());
        $alertTypes->register(new SiteDebugEnabled());
        $alertTypes->register(new SiteNotInProduction());
        $alertTypes->register(new SiteOnForgeDomain());
        $alertTypes->register(new SiteReportIncorrect());
        $alertTypes->register(new SiteReportUnauthorised());
        $alertTypes->register(new SiteSchedulerNotRunning());
        $alertTypes->register(new SiteLogEntryCritical());
        $alertTypes->register(new SiteLogEntryWarning());
        $alertTypes->register(new SiteLogEntryNotice());
        $alertTypes->register(new ServerMonitorAlert());
        $alertTypes->register(new ServerMonitorMissing());

        Alert::addGlobalScope(new RegisteredAlertTypes($alertTypes));
        AlertCheck::addGlobalScope(new RegisteredAlertTypes($alertTypes));

        $events->listen(AlertHistoryEntryCreated::class, BroadcastAlertHistoryEntry::class);
        $events->listen(AlertOpened::class, SendAlertNotifications::class);
        $events->listen(SiteEndpointChecked::class, EvaluateSiteEndpointDown::class);
        $events->listen(SiteInspected::class, EvaluateSiteDebugEnabled::class);
        $events->listen(SiteInspected::class, EvaluateSiteNotInProduction::class);
        $events->listen(SiteInspected::class, EvaluateSiteOnForgeDomain::class);
        $events->listen(SiteInspected::class, EvaluateSiteReportUnauthorised::class);
        $events->listen(SiteInspected::class, EvaluateSiteReportIncorrect::class);
        $events->listen(SiteInspected::class, EvaluateSiteSchedulerNotRunning::class);
        $events->listen(SiteLogEntryFound::class, EvaluateSiteLogEntries::class);
        $events->listen(RepositoriesCollected::class, EvaluateRepositoryMissingOnRepositoriesCollected::class);
        $events->listen(RepositoryMissingIgnored::class, EvaluateRepositoryMissingOnRepositoryMissingIgnored::class);
        $events->listen(ComposerJsonChanged::class, EvaluateComposerWarningOnComposerJsonChanged::class);
        $events->listen(ComposerLockChanged::class, EvaluateComposerWarningOnComposerLockChanged::class);
        $events->listen(ComposerJsonChanged::class, EvaluateComposerMinimumStability::class);
        $events->listen(ComposerJsonChanged::class, EvaluatePhpConstraintOnComposerJsonChanged::class);
        $events->listen(PackageJsonChanged::class, EvaluateNpmWarningOnPackageJsonChanged::class);
        $events->listen(PackageLockChanged::class, EvaluateNpmWarningOnPackageLockChanged::class);
        $events->listen(ComposerJsonChanged::class, EvaluateDependabotCoverageOnComposerJsonChanged::class);
        $events->listen(ComposerLockChanged::class, EvaluateDependabotCoverageOnComposerLockChanged::class);
        $events->listen(DependabotYmlChanged::class, EvaluateDependabotCoverageOnDependabotYmlChanged::class);
        $events->listen(PackageJsonChanged::class, EvaluateDependabotCoverageOnPackageJsonChanged::class);
        $events->listen(PackageLockChanged::class, EvaluateDependabotCoverageOnPackageLockChanged::class);
        $events->listen(ComposerJsonChanged::class, EvaluateDependabotRulesOnComposerJsonChanged::class);
        $events->listen(ComposerLockChanged::class, EvaluateDependabotRulesOnComposerLockChanged::class);
        $events->listen(DependabotYmlChanged::class, EvaluateDependabotRulesOnDependabotYmlChanged::class);
        $events->listen(PackageJsonChanged::class, EvaluateDependabotRulesOnPackageJsonChanged::class);
        $events->listen(PackageLockChanged::class, EvaluateDependabotRulesOnPackageLockChanged::class);
        $events->listen(RepositoriesCollected::class, EvaluateDependabotRulesOnRepositoriesCollected::class);
        $events->listen(WorkflowRunsFailed::class, EvaluateDependabotUpdateFailed::class);
        $events->listen(DependabotSecurityUpdatesCollected::class, EvaluateDependabotSecurityUpdatesOff::class);
        $events->listen(SitesCollected::class, EvaluateSiteMissingOnSitesCollected::class);
        $events->listen(SiteMissingIgnored::class, EvaluateSiteMissingOnSiteMissingIgnored::class);
        $events->listen(RepositoriesCollected::class, EvaluateSiteBehindOnRepositoriesCollected::class);
        $events->listen(SitesCollected::class, EvaluateSiteBehindOnSitesCollected::class);
        $events->listen(SitesCollected::class, EvaluatePhpConstraintOnSitesCollected::class);
        $events->listen(SitesCollected::class, EvaluateSiteDeploymentFailed::class);
        $events->listen(SitesCollected::class, EvaluateSiteDeploymentOverdue::class);
        $events->listen(SiteInspected::class, EvaluateSiteQueueWorkerNotRunningOnSiteInspected::class);
        $events->listen(SiteProcessesCollected::class, EvaluateSiteQueueWorkerNotRunningOnSiteProcessesCollected::class);
        $events->listen(ServerMonitorsCollected::class, EvaluateServerMonitorAlertOnServerMonitorsCollected::class);
        $events->listen(ServerMonitorsCollected::class, EvaluateServerMonitorMissingOnServerMonitorsCollected::class);

        if ($configuration->get('compass.slack.webhook_url') !== null && $configuration->get('compass.slack.alert_level') !== null) {
            $events->listen(AlertOpened::class, PostAlertToSlack::class);
        }

        AlertHistoryEntry::created(static function (AlertHistoryEntry $alertHistoryEntry) use ($events): void {
            $events->dispatch(new AlertHistoryEntryCreated($alertHistoryEntry));
        });
    }

    public function register(): void
    {
        $this->app->singleton(AlertTypes::class);

        $this->app
            ->when(SiteBehindEvaluator::class)
            ->needs('$behindGraceMinutes')
            ->give(static function (Container $container): int {
                return $container->make(ConfigurationRepository::class)->integer('compass.behind_grace_minutes');
            });

        $this->app
            ->when(PostAlertToSlack::class)
            ->needs(AlertLevel::class)
            ->give(static function (Container $container): AlertLevel {
                return AlertLevel::from($container->make(ConfigurationRepository::class)->string('compass.slack.alert_level'));
            });

        $this->app
            ->when(PostAlertToSlack::class)
            ->needs('$slackWebhookUrl')
            ->give(static function (Container $container): string {
                return $container->make(ConfigurationRepository::class)->string('compass.slack.webhook_url');
            });
    }
}
