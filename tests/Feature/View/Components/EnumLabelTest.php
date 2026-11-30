<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\RunStatus;
use Maarheeze\Compass\View\Components\EnumLabel;

test('label is the translated label of the enum value', function (): void {
    $enumLabel = $this->application()->make(EnumLabel::class, ['labelledEnum' => RunStatus::FAILED]);

    expect($enumLabel->label)
        ->toBe('Failed');
});
