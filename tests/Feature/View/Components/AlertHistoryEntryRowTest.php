<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Maarheeze\Compass\View\Components\AlertHistoryEntryRow;

test('alert url is the page of the alert of the entry', function (): void {
    $alertHistoryEntry = AlertHistoryEntry::factory()->create();

    $alertHistoryEntryRow = $this->application()->make(AlertHistoryEntryRow::class, ['alertHistoryEntry' => $alertHistoryEntry]);

    expect($alertHistoryEntryRow->alertUrl)
        ->toBe(route(RouteName::ALERT, $alertHistoryEntry->alert));
});
