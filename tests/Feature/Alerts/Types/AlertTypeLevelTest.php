<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;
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

test('level is the level of the alert type', function (AlertType $alertType, AlertLevel $alertLevel): void {
    $level = $alertType->level();

    expect($level)
        ->toBe($alertLevel);
})->with([
    [new ComposerLibraryWithLock(), AlertLevel::WARNING],
    [new ComposerMinimumStabilityUnstable(), AlertLevel::WARNING],
    [new ComposerPhpConstraintBelowSites(), AlertLevel::NOTICE],
    [new ComposerProjectWithoutLock(), AlertLevel::WARNING],
    [new ComposerTypeMissing(), AlertLevel::WARNING],
    [new ComposerTypeUnknown(), AlertLevel::WARNING],
    [new DependabotComposerConfigDiffers(), AlertLevel::WARNING],
    [new DependabotComposerMissing(), AlertLevel::WARNING],
    [new DependabotNpmConfigDiffers(), AlertLevel::WARNING],
    [new DependabotNpmMissing(), AlertLevel::WARNING],
    [new DependabotSecurityUpdatesOff(), AlertLevel::WARNING],
    [new DependabotUpdateFailed(), AlertLevel::WARNING],
    [new NpmWithoutLock(), AlertLevel::WARNING],
    [new RepositoryMissing(), AlertLevel::NOTICE],
    [new ServerMonitorAlert(), AlertLevel::CRITICAL],
    [new ServerMonitorMissing(), AlertLevel::WARNING],
    [new SiteBehind(), AlertLevel::NOTICE],
    [new SiteDebugEnabled(), AlertLevel::CRITICAL],
    [new SiteDeploymentFailed(), AlertLevel::WARNING],
    [new SiteDeploymentOverdue(), AlertLevel::NOTICE],
    [new SiteEndpointDown(), AlertLevel::CRITICAL],
    [new SiteLogEntryCritical(), AlertLevel::CRITICAL],
    [new SiteLogEntryNotice(), AlertLevel::NOTICE],
    [new SiteLogEntryWarning(), AlertLevel::WARNING],
    [new SiteMissing(), AlertLevel::NOTICE],
    [new SiteNotInProduction(), AlertLevel::WARNING],
    [new SiteOnForgeDomain(), AlertLevel::CRITICAL],
    [new SiteQueueWorkerNotRunning(), AlertLevel::CRITICAL],
    [new SiteReportIncorrect(), AlertLevel::WARNING],
    [new SiteReportUnauthorised(), AlertLevel::WARNING],
    [new SiteSchedulerNotRunning(), AlertLevel::CRITICAL],
]);
