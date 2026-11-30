<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Http\AlertHistoryEntryTypeFilter;
use Maarheeze\Compass\Models\AlertHistoryEntry;

test('entry types filter is filtered on the entry type', function (): void {
    $entryTypesFilter = AlertHistoryEntryTypeFilter::entryTypesFilter(new FilterOptionCollection(), $this->app->make(Translator::class));

    expect($entryTypesFilter->parameterNames)
        ->toBe([AlertHistoryEntryTypeFilter::ENTRY_TYPE_PARAMETER]);
});

test('entry types filter holds the entry type filter options', function (): void {
    $entryTypeFilterOptions = new FilterOptionCollection();

    $entryTypesFilter = AlertHistoryEntryTypeFilter::entryTypesFilter($entryTypeFilterOptions, $this->app->make(Translator::class));

    expect($entryTypesFilter->options)
        ->toBe($entryTypeFilterOptions);
});

test('entry type route parameters select the entry type', function (): void {
    $alertHistoryEntryType = fake()->randomElement(AlertHistoryEntryType::cases());

    $entryTypeRouteParameters = AlertHistoryEntryTypeFilter::entryTypeRouteParameters($alertHistoryEntryType);

    expect($entryTypeRouteParameters)
        ->toBe([AlertHistoryEntryTypeFilter::ENTRY_TYPE_PARAMETER => $alertHistoryEntryType->value]);
});

test('alert history entries of every type are all the entries', function (): void {
    $alertHistoryEntries = AlertHistoryEntry::factory()
        ->count(2)
        ->create();
    $alertHistoryEntryTypeFilter = AlertHistoryEntryTypeFilter::everyType();

    $filteredAlertHistoryEntries = $alertHistoryEntryTypeFilter->alertHistoryEntries(AlertHistoryEntry::query())->get();

    expect($filteredAlertHistoryEntries->modelKeys())
        ->toEqualCanonicalizing($alertHistoryEntries->modelKeys());
});

test('alert history entries of an entry type are the entries of that type', function (): void {
    [$alertHistoryEntryType, $otherAlertHistoryEntryType] = fake()->randomElements(AlertHistoryEntryType::cases(), 2);
    $alertHistoryEntry = AlertHistoryEntry::factory()->create(['type' => $alertHistoryEntryType]);
    AlertHistoryEntry::factory()->create(['type' => $otherAlertHistoryEntryType]);
    $alertHistoryEntryTypeFilter = AlertHistoryEntryTypeFilter::ofEntryType($alertHistoryEntryType);

    $filteredAlertHistoryEntries = $alertHistoryEntryTypeFilter->alertHistoryEntries(AlertHistoryEntry::query())->get();

    expect($filteredAlertHistoryEntries->modelKeys())
        ->toEqual([$alertHistoryEntry->getKey()]);
});
