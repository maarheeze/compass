<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertConfirmation;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Webmozart\Assert\Assert;

test('confirmed entry type is the flashed history entry type', function (): void {
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);

    $alertConfirmation = $this->application()->make(AlertConfirmation::class);
    $alertConfirmation->flash($alertHistoryEntryType);

    expect($alertConfirmation->confirmedEntryType())
        ->toBe($alertHistoryEntryType);
});

test('confirmed entry type is null when nothing was flashed', function (): void {
    $alertConfirmation = $this->application()->make(AlertConfirmation::class);

    expect($alertConfirmation->confirmedEntryType())
        ->toBeNull();
});
