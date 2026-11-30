<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\FilterOption;
use Webmozart\Assert\Assert;

test('listed is the entries newest first', function (): void {
    $earlierAlertHistoryEntry = AlertHistoryEntry::factory()->create([
        'occurred_at' => fake()->dateTimeBetween('-2 months', '-1 month'),
    ]);
    $laterAlertHistoryEntry = AlertHistoryEntry::factory()->create([
        'occurred_at' => fake()->dateTimeBetween('-1 month'),
    ]);

    $listedAlertHistoryEntries = AlertHistoryEntry::query()->listed();

    expect($listedAlertHistoryEntries->modelKeys())
        ->toEqual([$laterAlertHistoryEntry->getKey(), $earlierAlertHistoryEntry->getKey()]);
});

test('listed loads the user of the entries', function (): void {
    AlertHistoryEntry::factory()
        ->markedDone()
        ->create();

    $listedAlertHistoryEntries = AlertHistoryEntry::query()->listed();

    expect($listedAlertHistoryEntries->sole()->relationLoaded('user'))
        ->toBeTrue();
});

test('listed page is the entries newest first', function (): void {
    $earlierAlertHistoryEntry = AlertHistoryEntry::factory()->create([
        'occurred_at' => fake()->dateTimeBetween('-2 months', '-1 month'),
    ]);
    $laterAlertHistoryEntry = AlertHistoryEntry::factory()->create([
        'occurred_at' => fake()->dateTimeBetween('-1 month'),
    ]);

    $listedAlertHistoryEntries = AlertHistoryEntry::query()->listedPage(new ItemsPerPage(fake()->numberBetween(2, 100)));

    expect($listedAlertHistoryEntries->getCollection()->modelKeys())
        ->toEqual([$laterAlertHistoryEntry->getKey(), $earlierAlertHistoryEntry->getKey()]);
});

test('listed page leaves out the entries of an alert type that is not registered', function (): void {
    AlertHistoryEntry::withoutEvents(static function (): AlertHistoryEntry {
        return AlertHistoryEntry::factory()
            ->for(Alert::factory()->state(['alert_type_identifier' => fake()->slug()]))
            ->create();
    });

    $listedAlertHistoryEntries = AlertHistoryEntry::query()->listedPage(new ItemsPerPage(fake()->numberBetween(1, 100)));

    expect($listedAlertHistoryEntries->total())
        ->toBe(0);
});

test('listed page holds the configured number of entries per page', function (): void {
    $itemsPerPage = new ItemsPerPage(fake()->numberBetween(1, 100));

    $listedAlertHistoryEntries = AlertHistoryEntry::query()->listedPage($itemsPerPage);

    expect($listedAlertHistoryEntries->perPage())
        ->toBe($itemsPerPage->value);
});

test('listed page loads the alert of the entries', function (): void {
    AlertHistoryEntry::factory()->create();

    $listedAlertHistoryEntries = AlertHistoryEntry::query()->listedPage(new ItemsPerPage(fake()->numberBetween(1, 100)));

    $listedAlertHistoryEntry = $listedAlertHistoryEntries->getCollection()->sole();
    expect($listedAlertHistoryEntry->relationLoaded('alert'))
        ->toBeTrue();
});

test('of alerts of is the entries of the alerts of the subject', function (): void {
    $repository = Repository::factory()->create();
    $repositoryAlert = Alert::factory()
        ->composerProjectWithoutLock()
        ->for($repository, 'subject')
        ->create();
    $repositoryAlertHistoryEntry = AlertHistoryEntry::factory()
        ->for($repositoryAlert)
        ->create();
    AlertHistoryEntry::factory()->create();

    $alertHistoryEntriesOfRepository = AlertHistoryEntry::query()
        ->ofAlertsOf($repository)
        ->get();

    expect($alertHistoryEntriesOfRepository->sole()->is($repositoryAlertHistoryEntry))
        ->toBeTrue();
});

test('of type is the entries of that type', function (): void {
    [$alertHistoryEntryType, $otherAlertHistoryEntryType] = new Collection(AlertHistoryEntryType::cases())->random(2)->all();
    $alertHistoryEntry = AlertHistoryEntry::factory()->create(['type' => $alertHistoryEntryType]);
    AlertHistoryEntry::factory()->create(['type' => $otherAlertHistoryEntryType]);

    $alertHistoryEntriesOfType = AlertHistoryEntry::query()
        ->ofType($alertHistoryEntryType)
        ->get();

    expect($alertHistoryEntriesOfType->modelKeys())
        ->toEqual([$alertHistoryEntry->getKey()]);
});

test('of alert type is the entries of the alerts of that type', function (): void {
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

    $alertHistoryEntriesOfAlertType = AlertHistoryEntry::query()
        ->ofAlertType($alertType)
        ->get();

    expect($alertHistoryEntriesOfAlertType->modelKeys())
        ->toEqual([$alertHistoryEntry->getKey()]);
});

test('entry type filter options count the entries of each type', function (): void {
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);
    AlertHistoryEntry::factory()->create(['type' => $alertHistoryEntryType]);
    $entryTypeRouteParameters = AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType);

    $entryTypeFilterOptions = AlertHistoryEntry::query()->entryTypeFilterOptions($this->application()->make(Translator::class));

    $entryTypeFilterOption = $entryTypeFilterOptions->firstOrFail(
        static function (FilterOption $filterOption) use ($entryTypeRouteParameters): bool {
            return $filterOption->queryParameters === $entryTypeRouteParameters;
        },
    );
    expect($entryTypeFilterOption->count)
        ->toBe(1);
});

test('alert type filter options count the entries of the alerts of each type', function (): void {
    $alertTypes = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes();
    $alertType = $alertTypes->random();
    AlertHistoryEntry::factory()
        ->for(Alert::factory()->state(['alert_type_identifier' => $alertType->identifier()]))
        ->create();
    $alertTypeRouteParameters = AlertHistoryEntryFilter::alertTypeRouteParameters($alertType);

    $alertTypeFilterOptions = AlertHistoryEntry::query()->alertTypeFilterOptions($alertTypes, $this->application()->make(Translator::class));

    $alertTypeFilterOption = $alertTypeFilterOptions->firstOrFail(
        static function (FilterOption $filterOption) use ($alertTypeRouteParameters): bool {
            return $filterOption->queryParameters === $alertTypeRouteParameters;
        },
    );
    expect($alertTypeFilterOption->count)
        ->toBe(1);
});
