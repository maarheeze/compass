<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\CollectedDependabotSecurityAlertCollection;
use Maarheeze\Compass\Tests\Fixtures\CollectedDependabotSecurityAlertFactory;

test('external references are the external references of the dependabot security alerts', function (): void {
    $collectedDependabotSecurityAlert = CollectedDependabotSecurityAlertFactory::make();

    $collectedDependabotSecurityAlertCollection = new CollectedDependabotSecurityAlertCollection([
        $collectedDependabotSecurityAlert,
    ]);
    $externalReferences = $collectedDependabotSecurityAlertCollection->externalReferences();

    expect($externalReferences->all())
        ->toBe([$collectedDependabotSecurityAlert->externalReference]);
});

test('repository lookup keys are the repository lookup keys of the dependabot security alerts', function (): void {
    $collectedDependabotSecurityAlert = CollectedDependabotSecurityAlertFactory::make();

    $collectedDependabotSecurityAlertCollection = new CollectedDependabotSecurityAlertCollection([
        $collectedDependabotSecurityAlert,
    ]);
    $repositoryLookupKeys = $collectedDependabotSecurityAlertCollection->repositoryLookupKeys();

    expect($repositoryLookupKeys->all())
        ->toBe([$collectedDependabotSecurityAlert->repositoryLookupKey]);
});
