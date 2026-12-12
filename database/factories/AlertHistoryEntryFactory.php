<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertReason;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Maarheeze\Compass\Models\User;
use Webmozart\Assert\Assert;

use function fake;

/**
 * @extends Factory<AlertHistoryEntry>
 */
class AlertHistoryEntryFactory extends Factory
{
    /** @var class-string<AlertHistoryEntry> */
    protected $model = AlertHistoryEntry::class;

    public function configure(): static
    {
        $type = fake()->randomElement(AlertHistoryEntryType::cases());
        Assert::isInstanceOf($type, AlertHistoryEntryType::class);

        return match ($type) {
            AlertHistoryEntryType::ASSIGNED => $this->assigned(),
            AlertHistoryEntryType::MARKED_DONE => $this->markedDone(),
            AlertHistoryEntryType::MUTED => $this->muted(),
            AlertHistoryEntryType::OPENED => $this->opened(),
            AlertHistoryEntryType::REASON_CHANGED => $this->reasonChanged(),
            AlertHistoryEntryType::RECURRED => $this->recurred(),
            AlertHistoryEntryType::REOPENED => $this->reopened(),
            AlertHistoryEntryType::RESOLVED => $this->resolved(),
            AlertHistoryEntryType::UNASSIGNED => $this->unassigned(),
            AlertHistoryEntryType::UNMUTED => $this->unmuted(),
        };
    }

    public function assigned(): static
    {
        return $this->state([
            'type' => AlertHistoryEntryType::ASSIGNED,
            'user_id' => User::factory(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'alert_id' => Alert::factory(),
            'occurred_at' => fake()->dateTimeBetween('-1 month'),
        ];
    }

    public function markedDone(): static
    {
        return $this->state([
            'type' => AlertHistoryEntryType::MARKED_DONE,
            'user_id' => User::factory(),
        ]);
    }

    public function muted(): static
    {
        return $this->state([
            'type' => AlertHistoryEntryType::MUTED,
            'user_id' => User::factory(),
        ]);
    }

    public function opened(): static
    {
        return $this->state([
            'type' => AlertHistoryEntryType::OPENED,
            'user_id' => null,
        ]);
    }

    public function reasonChanged(): static
    {
        return $this->state([
            'type' => AlertHistoryEntryType::REASON_CHANGED,
            'user_id' => null,
            'reason' => new AlertReason(fake()->word(), fake()->optional()->word()),
        ]);
    }

    public function recurred(): static
    {
        return $this->state([
            'type' => AlertHistoryEntryType::RECURRED,
            'user_id' => null,
        ]);
    }

    public function reopened(): static
    {
        return $this->state([
            'type' => AlertHistoryEntryType::REOPENED,
            'user_id' => User::factory(),
        ]);
    }

    public function resolved(): static
    {
        return $this->state([
            'type' => AlertHistoryEntryType::RESOLVED,
            'user_id' => null,
        ]);
    }

    public function unassigned(): static
    {
        return $this->state([
            'type' => AlertHistoryEntryType::UNASSIGNED,
            'user_id' => User::factory(),
        ]);
    }

    public function unmuted(): static
    {
        return $this->state([
            'type' => AlertHistoryEntryType::UNMUTED,
            'user_id' => User::factory(),
        ]);
    }
}
