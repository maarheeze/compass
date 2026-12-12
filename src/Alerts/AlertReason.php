<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

readonly class AlertReason
{
    public function __construct(
        public string $translationKey,
        public ?string $value,
    ) {
    }

    public function equals(AlertReason $alertReason): bool
    {
        return $this->translationKey === $alertReason->translationKey && $this->value === $alertReason->value;
    }
}
