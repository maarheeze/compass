<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\CollectedSecurityAlertCollection;
use Maarheeze\Compass\Tests\Fixtures\CollectedSecurityAlertFactory;

test('external references are the external references of the security alerts', function (): void {
    $collectedSecurityAlert = CollectedSecurityAlertFactory::make();

    $collectedSecurityAlertCollection = new CollectedSecurityAlertCollection([
        $collectedSecurityAlert,
    ]);
    $externalReferences = $collectedSecurityAlertCollection->externalReferences();

    expect($externalReferences->all())
        ->toBe([$collectedSecurityAlert->externalReference]);
});

test('repository lookup keys are the repository lookup keys of the security alerts', function (): void {
    $collectedSecurityAlert = CollectedSecurityAlertFactory::make();

    $collectedSecurityAlertCollection = new CollectedSecurityAlertCollection([
        $collectedSecurityAlert,
    ]);
    $repositoryLookupKeys = $collectedSecurityAlertCollection->repositoryLookupKeys();

    expect($repositoryLookupKeys->all())
        ->toBe([$collectedSecurityAlert->repositoryLookupKey]);
});
