<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use LogicException;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\User;
use Psr\Clock\ClockInterface;
use Throwable;

readonly class AlertAssigner
{
    public function __construct(
        private ClockInterface $clock,
        private ConnectionInterface $connection,
    ) {
    }

    public function assignedToMe(Alert $alert, User $user): Alert
    {
        $assignedAlert = clone $alert;
        $assignedAlert->assignee_id = $user->id;
        $assignedAlert->setRelation('assignee', $user);

        return $assignedAlert;
    }

    /**
     * @throws Throwable
     */
    public function assignToMe(Alert $alert, User $user): void
    {
        if (!$this->canAssignToMe($alert, $user)) {
            throw new LogicException('alert cannot be assigned');
        }

        $assignedAlert = $this->assignedToMe($alert, $user);
        $assignedAt = CarbonImmutable::instance($this->clock->now());

        $this->connection->transaction(static function () use ($assignedAlert, $assignedAt, $user): void {
            $assignedAlert->save();
            $assignedAlert->historyEntries()->create([
                'type' => AlertHistoryEntryType::ASSIGNED,
                'occurred_at' => $assignedAt,
                'user_id' => $user->id,
            ]);
        });
    }

    public function canAssignToMe(Alert $alert, User $user): bool
    {
        if ($alert->status === AlertStatus::DONE) {
            return false;
        }

        return $alert->assignee_id === null || !$alert->assignee_id->equals($user->id);
    }

    public function canUnassign(Alert $alert): bool
    {
        return $alert->assignee_id !== null;
    }

    /**
     * @throws Throwable
     */
    public function unassign(Alert $alert, User $user): void
    {
        if (!$this->canUnassign($alert)) {
            throw new LogicException('alert cannot be unassigned');
        }

        $unassignedAlert = $this->unassigned($alert);
        $unassignedAt = CarbonImmutable::instance($this->clock->now());

        $this->connection->transaction(static function () use ($unassignedAlert, $unassignedAt, $user): void {
            $unassignedAlert->save();
            $unassignedAlert->historyEntries()->create([
                'type' => AlertHistoryEntryType::UNASSIGNED,
                'occurred_at' => $unassignedAt,
                'user_id' => $user->id,
            ]);
        });
    }

    public function unassigned(Alert $alert): Alert
    {
        $unassignedAlert = clone $alert;
        $unassignedAlert->assignee_id = null;
        $unassignedAlert->setRelation('assignee', null);

        return $unassignedAlert;
    }
}
