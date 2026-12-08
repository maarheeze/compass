<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\View\Components\NotificationLevelLabel;

test('label is the level and the ones above it', function (): void {
    $notificationLevelLabel = $this->application()->make(NotificationLevelLabel::class, [
        'alertLevel' => AlertLevel::WARNING,
    ]);

    expect($notificationLevelLabel->label)
        ->toBe('Warning and up');
});

test('label is nothing without a level', function (): void {
    $notificationLevelLabel = $this->application()->make(NotificationLevelLabel::class, [
        'alertLevel' => null,
    ]);

    expect($notificationLevelLabel->label)
        ->toBe('Nothing');
});
