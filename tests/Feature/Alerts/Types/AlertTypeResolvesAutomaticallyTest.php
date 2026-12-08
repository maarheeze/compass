<?php

declare(strict_types=1);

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

test('resolves automatically is true for an alert type whose condition is observed to go', function (AlertType $alertType): void {
    $resolvesAutomatically = $alertType->resolvesAutomatically();

    expect($resolvesAutomatically)
        ->toBeTrue();
})->with([
    [new ComposerLibraryWithLock()],
    [new ComposerMinimumStabilityUnstable()],
    [new ComposerPhpConstraintBelowSites()],
    [new ComposerProjectWithoutLock()],
    [new ComposerTypeMissing()],
    [new ComposerTypeUnknown()],
    [new DependabotComposerConfigDiffers()],
    [new DependabotComposerMissing()],
    [new DependabotNpmConfigDiffers()],
    [new DependabotNpmMissing()],
    [new DependabotSecurityUpdatesOff()],
    [new NpmWithoutLock()],
    [new RepositoryMissing()],
    [new ServerMonitorAlert()],
    [new ServerMonitorMissing()],
    [new SiteBehind()],
    [new SiteDebugEnabled()],
    [new SiteDeploymentFailed()],
    [new SiteDeploymentOverdue()],
    [new SiteEndpointDown()],
    [new SiteMissing()],
    [new SiteNotInProduction()],
    [new SiteOnForgeDomain()],
    [new SiteQueueWorkerNotRunning()],
    [new SiteReportIncorrect()],
    [new SiteReportUnauthorised()],
    [new SiteSchedulerNotRunning()],
]);

test('resolves automatically is false for a failed dependabot update, which only marking done closes', function (): void {
    $resolvesAutomatically = new DependabotUpdateFailed()->resolvesAutomatically();

    expect($resolvesAutomatically)
        ->toBeFalse();
});

test('resolves automatically is false for a site log entry, which only marking done closes', function (AlertType $alertType): void {
    $resolvesAutomatically = $alertType->resolvesAutomatically();

    expect($resolvesAutomatically)
        ->toBeFalse();
})->with([
    [new SiteLogEntryCritical()],
    [new SiteLogEntryNotice()],
    [new SiteLogEntryWarning()],
]);
