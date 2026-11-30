<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Maarheeze\Compass\View\FilterOption;
use Webmozart\Assert\Assert;

test('alert type route parameters select the alert type', function (): void {
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->random();

    $alertTypeRouteParameters = AlertHistoryEntryFilter::alertTypeRouteParameters($alertType);

    expect($alertTypeRouteParameters)
        ->toBe([AlertHistoryEntryFilter::ALERT_TYPE_PARAMETER => $alertType->identifier()]);
});

test('entry type route parameters select the entry type', function (): void {
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);

    $entryTypeRouteParameters = AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType);

    expect($entryTypeRouteParameters)
        ->toBe([AlertHistoryEntryFilter::ENTRY_TYPE_PARAMETER => $alertHistoryEntryType->value]);
});

test('alert history entries without a filter are all the entries', function (): void {
    $alertHistoryEntries = AlertHistoryEntry::factory()
        ->count(2)
        ->create();
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null);

    $filteredAlertHistoryEntries = $alertHistoryEntryFilter->alertHistoryEntries(AlertHistoryEntry::query())->get();

    expect($filteredAlertHistoryEntries->modelKeys())
        ->toEqualCanonicalizing($alertHistoryEntries->modelKeys());
});

test('alert history entries of an alert type and an entry type are the entries of both', function (): void {
    [$alertType, $otherAlertType] = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->random(2)
        ->all();
    [$alertHistoryEntryType, $otherAlertHistoryEntryType] = new Collection(AlertHistoryEntryType::cases())->random(2)->all();
    $matchingAlertHistoryEntry = AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $alertType->identifier()]))
        ->create(['type' => $alertHistoryEntryType]);
    AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $alertType->identifier()]))
        ->create(['type' => $otherAlertHistoryEntryType]);
    AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $otherAlertType->identifier()]))
        ->create(['type' => $alertHistoryEntryType]);
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter($alertType, $alertHistoryEntryType);

    $filteredAlertHistoryEntries = $alertHistoryEntryFilter->alertHistoryEntries(AlertHistoryEntry::query())->get();

    expect($filteredAlertHistoryEntries->sole()->is($matchingAlertHistoryEntry))
        ->toBeTrue();
});

test('alert types filter is filtered on the alert type', function (): void {
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null);

    $alertTypesFilter = $alertHistoryEntryFilter->alertTypesFilter(
        AlertHistoryEntry::query(),
        $this->application()
            ->make(AlertTypes::class)
            ->alertTypes(),
        $this->application()->make(Translator::class),
    );

    expect($alertTypesFilter->parameterNames)
        ->toBe([AlertHistoryEntryFilter::ALERT_TYPE_PARAMETER]);
});

test('alert types filter counts only the entries of the chosen entry type', function (): void {
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->random();
    [$alertHistoryEntryType, $otherAlertHistoryEntryType] = new Collection(AlertHistoryEntryType::cases())->random(2)->all();
    AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $alertType->identifier()]))
        ->create(['type' => $alertHistoryEntryType]);
    AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $alertType->identifier()]))
        ->create(['type' => $otherAlertHistoryEntryType]);
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, $alertHistoryEntryType);

    $alertTypesFilter = $alertHistoryEntryFilter->alertTypesFilter(
        AlertHistoryEntry::query(),
        $this->application()
            ->make(AlertTypes::class)
            ->alertTypes(),
        $this->application()->make(Translator::class),
    );

    $alertTypeOption = $alertTypesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($alertType): bool {
        return $filterOption->queryParameters === AlertHistoryEntryFilter::alertTypeRouteParameters($alertType);
    });
    expect($alertTypeOption->count)
        ->toBe(1);
});

test('alert types filter counts the entries of every alert type on a chosen alert type', function (): void {
    [$alertType, $otherAlertType] = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->random(2)
        ->all();
    AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $otherAlertType->identifier()]))
        ->create();
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter($alertType, null);

    $alertTypesFilter = $alertHistoryEntryFilter->alertTypesFilter(
        AlertHistoryEntry::query(),
        $this->application()
            ->make(AlertTypes::class)
            ->alertTypes(),
        $this->application()->make(Translator::class),
    );

    $otherAlertTypeOption = $alertTypesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($otherAlertType): bool {
        return $filterOption->queryParameters === AlertHistoryEntryFilter::alertTypeRouteParameters($otherAlertType);
    });
    expect($otherAlertTypeOption->count)
        ->toBe(1);
});

test('entry types filter is filtered on the entry type', function (): void {
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null);

    $entryTypesFilter = $alertHistoryEntryFilter->entryTypesFilter(AlertHistoryEntry::query(), $this->application()->make(Translator::class));

    expect($entryTypesFilter->parameterNames)
        ->toBe([AlertHistoryEntryFilter::ENTRY_TYPE_PARAMETER]);
});

test('entry types filter counts only the entries of the chosen alert type', function (): void {
    [$alertType, $otherAlertType] = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->random(2)
        ->all();
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);
    AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $alertType->identifier()]))
        ->create(['type' => $alertHistoryEntryType]);
    AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $otherAlertType->identifier()]))
        ->create(['type' => $alertHistoryEntryType]);
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter($alertType, null);

    $entryTypesFilter = $alertHistoryEntryFilter->entryTypesFilter(AlertHistoryEntry::query(), $this->application()->make(Translator::class));

    $entryTypeOption = $entryTypesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($alertHistoryEntryType): bool {
        return $filterOption->queryParameters === AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType);
    });
    expect($entryTypeOption->count)
        ->toBe(1);
});

test('entry types filter counts the entries of every entry type on a chosen entry type', function (): void {
    [$alertHistoryEntryType, $otherAlertHistoryEntryType] = new Collection(AlertHistoryEntryType::cases())->random(2)->all();
    AlertHistoryEntry::factory()->create(['type' => $otherAlertHistoryEntryType]);
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, $alertHistoryEntryType);

    $entryTypesFilter = $alertHistoryEntryFilter->entryTypesFilter(AlertHistoryEntry::query(), $this->application()->make(Translator::class));

    $otherEntryTypeOption = $entryTypesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($otherAlertHistoryEntryType): bool {
        return $filterOption->queryParameters === AlertHistoryEntryFilter::entryTypeRouteParameters($otherAlertHistoryEntryType);
    });
    expect($otherEntryTypeOption->count)
        ->toBe(1);
});
