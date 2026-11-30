<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Http\AlertHistoryEntryTypeFilter;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Webmozart\Assert\Assert;

test('entry types filter is filtered on the entry type', function (): void {
    $entryTypesFilter = AlertHistoryEntryTypeFilter::entryTypesFilter(new FilterOptionCollection(), $this->application()->make(Translator::class));

    expect($entryTypesFilter->parameterNames)
        ->toBe([AlertHistoryEntryTypeFilter::ENTRY_TYPE_PARAMETER]);
});

test('entry types filter holds the entry type filter options', function (): void {
    $entryTypeFilterOptions = new FilterOptionCollection();

    $entryTypesFilter = AlertHistoryEntryTypeFilter::entryTypesFilter($entryTypeFilterOptions, $this->application()->make(Translator::class));

    expect($entryTypesFilter->options)
        ->toBe($entryTypeFilterOptions);
});

test('entry type route parameters select the entry type', function (): void {
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);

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
    [$alertHistoryEntryType, $otherAlertHistoryEntryType] = new Collection(AlertHistoryEntryType::cases())->random(2)->all();
    $alertHistoryEntry = AlertHistoryEntry::factory()->create(['type' => $alertHistoryEntryType]);
    AlertHistoryEntry::factory()->create(['type' => $otherAlertHistoryEntryType]);
    $alertHistoryEntryTypeFilter = AlertHistoryEntryTypeFilter::ofEntryType($alertHistoryEntryType);

    $filteredAlertHistoryEntries = $alertHistoryEntryTypeFilter->alertHistoryEntries(AlertHistoryEntry::query())->get();

    expect($filteredAlertHistoryEntries->modelKeys())
        ->toEqual([$alertHistoryEntry->getKey()]);
});
