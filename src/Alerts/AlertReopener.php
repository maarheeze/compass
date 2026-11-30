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

readonly class AlertReopener
{
    public function __construct(
        private ClockInterface $clock,
        private ConnectionInterface $connection,
        private ManuallyResolvedAlertCheck $manuallyResolvedAlertCheck,
    ) {
    }

    public function canReopen(Alert $alert): bool
    {
        return $this->reopenableAlertQuery($alert)->exists();
    }

    /**
     * @throws Throwable
     */
    public function reopen(Alert $alert, User $user): void
    {
        $reopenedAlert = $this->reopened($this->reopenableAlertQuery($alert)->firstOrFail());
        $reopenedAt = CarbonImmutable::instance($this->clock->now());
        $manuallyResolvedAlertCheck = $this->manuallyResolvedAlertCheck;

        $this->connection->transaction(static function () use ($manuallyResolvedAlertCheck, $reopenedAlert, $reopenedAt, $user): void {
            $reopenedAlert->save();
            $reopenedAlert->historyEntries()->create([
                'type' => AlertHistoryEntryType::REOPENED,
                'occurred_at' => $reopenedAt,
                'user_id' => $user->id,
            ]);
            $manuallyResolvedAlertCheck->recordActive($reopenedAlert);
        });
    }

    public function reopened(Alert $alert): Alert
    {
        $reopenedAlert = clone $alert;
        $reopenedAlert->status = AlertStatus::OPEN;
        $reopenedAlert->done_at = null;

        return $reopenedAlert;
    }

    private function reopenableAlertQuery(Alert $alert): AlertBuilder
    {
        return Alert::query()
            ->whereKey($alert->id)
            ->done()
            ->whereNotExists(
                Alert::query()
                    ->ofSameSubjectAs($alert)
                    ->ofSameTypeAs($alert)
                    ->notDone(),
            );
    }
}
