<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;

readonly class ManuallyResolvedAlertCheck
{
    public function __construct(
        private AlertTypes $alertTypes,
    ) {
    }

    public function recordActive(Alert $alert): void
    {
        $this->record($alert, ConditionState::ACTIVE);
    }

    public function recordResolved(Alert $alert): void
    {
        $this->record($alert, ConditionState::RESOLVED);
    }

    private function record(Alert $alert, ConditionState $condition): void
    {
        if ($this->alertTypes->alertType($alert->alert_type_identifier)->resolvesAutomatically()) {
            return;
        }

        AlertCheck::query()
            ->ofAlert($alert)
            ->update(['condition' => $condition]);
    }
}
