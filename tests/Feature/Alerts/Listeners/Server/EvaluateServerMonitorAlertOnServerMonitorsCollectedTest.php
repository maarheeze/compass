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

test('handle observes each monitor of the server whose monitors were collected', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $server = Server::factory()->create();
    $serverMonitorInAlert = ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'state' => ServerMonitorState::ALERT,
    ]);
    $serverMonitorThatIsOk = ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'state' => ServerMonitorState::OK,
    ]);

    $evaluateServerMonitorAlertOnServerMonitorsCollected = $this->application()->make(EvaluateServerMonitorAlertOnServerMonitorsCollected::class);
    $evaluateServerMonitorAlertOnServerMonitorsCollected->handle(new ServerMonitorsCollected($server));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($serverMonitorInAlert, $serverMonitorThatIsOk): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($serverMonitorInAlert): bool {
                return $conditionObservation->alertType instanceof ServerMonitorAlert
                    && $conditionObservation->subject instanceof ServerMonitor
                    && $conditionObservation->subject->is($serverMonitorInAlert);
            })
                && $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($serverMonitorThatIsOk): bool {
                    return $conditionObservation->alertType instanceof ServerMonitorAlert
                        && $conditionObservation->subject instanceof ServerMonitor
                        && $conditionObservation->subject->is($serverMonitorThatIsOk);
                });
        },
    );
});

test('handle observes nothing for a server whose monitors are all in an unknown state', function (): void {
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
