<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Http\AlertTypeFilter;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertHistoryEntry;

test('alert types filter is filtered on the alert type', function (): void {
    $alertTypesFilter = AlertTypeFilter::alertTypesFilter(new FilterOptionCollection(), $this->application()->make(Translator::class));

    expect($alertTypesFilter->parameterNames)
        ->toBe([AlertTypeFilter::ALERT_TYPE_PARAMETER]);
});

test('alert types filter holds the alert type filter options', function (): void {
    $alertTypeFilterOptions = new FilterOptionCollection();

    $alertTypesFilter = AlertTypeFilter::alertTypesFilter($alertTypeFilterOptions, $this->application()->make(Translator::class));

    expect($alertTypesFilter->options)
        ->toBe($alertTypeFilterOptions);
});

test('alert type route parameters select the alert type', function (): void {
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->random();

    $alertTypeRouteParameters = AlertTypeFilter::alertTypeRouteParameters($alertType);

    expect($alertTypeRouteParameters)
        ->toBe([AlertTypeFilter::ALERT_TYPE_PARAMETER => $alertType->identifier()]);
});

test('alert history entries of every alert type are all the entries', function (): void {
    $alertHistoryEntries = AlertHistoryEntry::factory()
        ->count(2)
        ->create();
    $alertTypeFilter = AlertTypeFilter::everyType();

    $filteredAlertHistoryEntries = $alertTypeFilter->alertHistoryEntries(AlertHistoryEntry::query())->get();

    expect($filteredAlertHistoryEntries->modelKeys())
        ->toEqualCanonicalizing($alertHistoryEntries->modelKeys());
});

test('alert history entries of an alert type are the entries of the alerts of that type', function (): void {
    [$alertType, $otherAlertType] = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->random(2)
        ->all();
    $alertHistoryEntry = AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $alertType->identifier()]))
        ->create();
    AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $otherAlertType->identifier()]))
        ->create();
    $alertTypeFilter = AlertTypeFilter::ofAlertType($alertType);

    $filteredAlertHistoryEntries = $alertTypeFilter->alertHistoryEntries(AlertHistoryEntry::query())->get();

    expect($filteredAlertHistoryEntries->modelKeys())
        ->toEqual([$alertHistoryEntry->getKey()]);
});
