<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Builders\AlertBuilder;
use Maarheeze\Compass\Models\User;
use Psr\Clock\ClockInterface;
use Throwable;

readonly class AlertDoneMarker
{
    public function __construct(
        private ClockInterface $clock,
        private ConnectionInterface $connection,
        private ManuallyResolvedAlertCheck $manuallyResolvedAlertCheck,
    ) {
    }

    public function canMarkDone(Alert $alert): bool
    {
        return $this->markableAlertQuery($alert)->exists();
    }

    /**
     * @throws Throwable
     */
    public function markDone(Alert $alert, User $user): void
    {
        $doneAlert = $this->markedDone($this->markableAlertQuery($alert)->firstOrFail());
        $manuallyResolvedAlertCheck = $this->manuallyResolvedAlertCheck;

        $this->connection->transaction(static function () use ($doneAlert, $manuallyResolvedAlertCheck, $user): void {
            $doneAlert->save();
            $doneAlert->historyEntries()->create([
                'type' => AlertHistoryEntryType::MARKED_DONE,
                'occurred_at' => $doneAlert->done_at,
                'user_id' => $user->id,
            ]);
            $manuallyResolvedAlertCheck->recordResolved($doneAlert);
        });
    }

    public function markedDone(Alert $alert): Alert
    {
        $doneAlert = clone $alert;
        $doneAlert->status = AlertStatus::DONE;
        $doneAlert->done_at = CarbonImmutable::instance($this->clock->now());

        return $doneAlert;
    }

    private function markableAlertQuery(Alert $alert): AlertBuilder
    {
        return Alert::query()
            ->whereKey($alert->id)
            ->notDone();
    }
}
