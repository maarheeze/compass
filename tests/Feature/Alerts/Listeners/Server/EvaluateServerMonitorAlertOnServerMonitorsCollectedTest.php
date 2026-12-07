<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\Server\EvaluateServerMonitorAlertOnServerMonitorsCollected;
use Maarheeze\Compass\Alerts\Types\ServerMonitorAlert;
use Maarheeze\Compass\Collector\Events\ServerMonitorsCollected;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;

test('handle observes the server whose monitors were collected', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $server = Server::factory()->create();
    ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'state' => fake()->randomElement([ServerMonitorState::OK, ServerMonitorState::ALERT]),
    ]);

    $evaluateServerMonitorAlertOnServerMonitorsCollected = $this->application()->make(EvaluateServerMonitorAlertOnServerMonitorsCollected::class);
    $evaluateServerMonitorAlertOnServerMonitorsCollected->handle(new ServerMonitorsCollected($server));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($server): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($server): bool {
                return $conditionObservation->alertType instanceof ServerMonitorAlert
                    && $conditionObservation->subject === $server;
            });
        },
    );
});

test('handle observes nothing for a server with a monitor in an unknown state and none in alert', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $server = Server::factory()->create();
    ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'state' => ServerMonitorState::UNKNOWN,
    ]);

    $evaluateServerMonitorAlertOnServerMonitorsCollected = $this->application()->make(EvaluateServerMonitorAlertOnServerMonitorsCollected::class);
    $evaluateServerMonitorAlertOnServerMonitorsCollected->handle(new ServerMonitorsCollected($server));

    $busFake->assertNotDispatched(HandleConditionObservations::class);
});
