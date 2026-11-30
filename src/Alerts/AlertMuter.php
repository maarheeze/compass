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

readonly class AlertMuter
{
    public function __construct(
        private ClockInterface $clock,
        private ConnectionInterface $connection,
    ) {
    }

    public function canMute(Alert $alert): bool
    {
        return $this->muteableAlertQuery($alert)->exists();
    }

    public function canUnmute(Alert $alert): bool
    {
        return $this->unmuteableAlertQuery($alert)->exists();
    }

    /**
     * @throws Throwable
     */
    public function mute(Alert $alert, User $user): void
    {
        $mutedAlert = $this->muted($this->muteableAlertQuery($alert)->firstOrFail());
        $mutedAt = CarbonImmutable::instance($this->clock->now());

        $this->connection->transaction(static function () use ($mutedAlert, $mutedAt, $user): void {
            $mutedAlert->save();
            $mutedAlert->historyEntries()->create([
                'type' => AlertHistoryEntryType::MUTED,
                'occurred_at' => $mutedAt,
                'user_id' => $user->id,
            ]);
        });
    }

    public function muted(Alert $alert): Alert
    {
        $mutedAlert = clone $alert;
        $mutedAlert->is_muted = true;

        return $mutedAlert;
    }

    /**
     * @throws Throwable
     */
    public function unmute(Alert $alert, User $user): void
    {
        $unmutedAlert = $this->unmuted($this->unmuteableAlertQuery($alert)->firstOrFail());
        $unmutedAt = CarbonImmutable::instance($this->clock->now());

        $this->connection->transaction(static function () use ($unmutedAlert, $unmutedAt, $user): void {
            $unmutedAlert->save();
            $unmutedAlert->historyEntries()->create([
                'type' => AlertHistoryEntryType::UNMUTED,
                'occurred_at' => $unmutedAt,
                'user_id' => $user->id,
            ]);
        });
    }

    public function unmuted(Alert $alert): Alert
    {
        $unmutedAlert = clone $alert;
        $unmutedAlert->is_muted = false;

        return $unmutedAlert;
    }

    private function muteableAlertQuery(Alert $alert): AlertBuilder
    {
        return Alert::query()
            ->whereKey($alert->id)
            ->notDone()
            ->notMuted();
    }

    private function unmuteableAlertQuery(Alert $alert): AlertBuilder
    {
        return Alert::query()
            ->whereKey($alert->id)
            ->muted();
    }
}
