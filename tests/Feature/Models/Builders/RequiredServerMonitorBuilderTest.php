<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Models\RequiredServerMonitor;
use Maarheeze\Compass\Models\Server;

test('listed is the required monitors in the order of their type', function (): void {
    $server = Server::factory()->create();
    $diskRequiredServerMonitor = RequiredServerMonitor::factory()->create([
        'server_id' => $server->id,
        'type' => ServerMonitorType::DISK,
    ]);
    $cpuLoadRequiredServerMonitor = RequiredServerMonitor::factory()->create([
        'server_id' => $server->id,
        'type' => ServerMonitorType::CPU_LOAD,
    ]);

    $listedRequiredServerMonitors = RequiredServerMonitor::query()->listed();

    expect($listedRequiredServerMonitors->modelKeys())
        ->toEqual([$cpuLoadRequiredServerMonitor->getKey(), $diskRequiredServerMonitor->getKey()]);
});
