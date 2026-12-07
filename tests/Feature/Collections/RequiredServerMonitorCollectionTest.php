<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\RequiredServerMonitorCollection;
use Maarheeze\Compass\Collections\ServerMonitorCollection;
use Maarheeze\Compass\Models\RequiredServerMonitor;
use Maarheeze\Compass\Models\ServerMonitor;

test('required server monitors missing from are the required monitors without a matching monitor', function (): void {
    $requiredServerMonitor = RequiredServerMonitor::factory()->create();
    $requiredServerMonitors = new RequiredServerMonitorCollection([$requiredServerMonitor]);

    $requiredServerMonitorsMissing = $requiredServerMonitors->requiredServerMonitorsMissingFrom(new ServerMonitorCollection());

    expect($requiredServerMonitorsMissing->modelKeys())
        ->toEqual([$requiredServerMonitor->getKey()]);
});

test('required server monitors missing from leave out a required monitor with a matching monitor', function (): void {
    $requiredServerMonitor = RequiredServerMonitor::factory()->create();
    $serverMonitor = ServerMonitor::factory()->create([
        'type' => $requiredServerMonitor->type,
        'operator' => $requiredServerMonitor->operator,
        'threshold' => $requiredServerMonitor->threshold,
    ]);
    $requiredServerMonitors = new RequiredServerMonitorCollection([$requiredServerMonitor]);

    $requiredServerMonitorsMissing = $requiredServerMonitors->requiredServerMonitorsMissingFrom(new ServerMonitorCollection([$serverMonitor]));

    expect($requiredServerMonitorsMissing)
        ->toBeEmpty();
});
