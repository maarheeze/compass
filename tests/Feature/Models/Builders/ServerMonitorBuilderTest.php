<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;

test('listed is the monitors in the order of their type', function (): void {
    $server = Server::factory()->create();
    $diskServerMonitor = ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'type' => ServerMonitorType::DISK,
    ]);
    $cpuLoadServerMonitor = ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'type' => ServerMonitorType::CPU_LOAD,
    ]);

    $listedServerMonitors = ServerMonitor::query()->listed();

    expect($listedServerMonitors->modelKeys())
        ->toEqual([$cpuLoadServerMonitor->getKey(), $diskServerMonitor->getKey()]);
});
