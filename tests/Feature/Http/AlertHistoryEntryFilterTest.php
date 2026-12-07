<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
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
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null, null);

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
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter($alertType, $alertHistoryEntryType, null);

    $filteredAlertHistoryEntries = $alertHistoryEntryFilter->alertHistoryEntries(AlertHistoryEntry::query())->get();

    expect($filteredAlertHistoryEntries->sole()->is($matchingAlertHistoryEntry))
        ->toBeTrue();
});

test('alert types filter is filtered on the alert type', function (): void {
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null, null);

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
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, $alertHistoryEntryType, null);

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
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter($alertType, null, null);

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
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null, null);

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
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter($alertType, null, null);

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
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, $alertHistoryEntryType, null);

    $entryTypesFilter = $alertHistoryEntryFilter->entryTypesFilter(AlertHistoryEntry::query(), $this->application()->make(Translator::class));

    $otherEntryTypeOption = $entryTypesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($otherAlertHistoryEntryType): bool {
        return $filterOption->queryParameters === AlertHistoryEntryFilter::entryTypeRouteParameters($otherAlertHistoryEntryType);
    });
    expect($otherEntryTypeOption->count)
        ->toBe(1);
});

test('site route parameters select the site', function (): void {
    $site = Site::factory()->create();

    $siteRouteParameters = AlertHistoryEntryFilter::siteRouteParameters($site);

    expect($siteRouteParameters)
        ->toBe([AlertHistoryEntryFilter::SITE_PARAMETER => $site->id->toString()]);
});

test('repository route parameters select the repository', function (): void {
    $repository = Repository::factory()->create();

    $repositoryRouteParameters = AlertHistoryEntryFilter::repositoryRouteParameters($repository);

    expect($repositoryRouteParameters)
        ->toBe([AlertHistoryEntryFilter::REPOSITORY_PARAMETER => $repository->id->toString()]);
});

test('server route parameters select the server', function (): void {
    $server = Server::factory()->create();

    $serverRouteParameters = AlertHistoryEntryFilter::serverRouteParameters($server);

    expect($serverRouteParameters)
        ->toBe([AlertHistoryEntryFilter::SERVER_PARAMETER => $server->id->toString()]);
});

test('alert history entries of a site are the entries of the alerts of the site and its endpoints', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $siteAlert = Alert::factory()
        ->siteMissing()
        ->for($siteEndpoint->siteReport->site, 'subject')
        ->create();
    $siteEndpointAlert = Alert::factory()
        ->siteEndpointDown()
        ->for($siteEndpoint, 'subject')
        ->create();
    $siteAlertHistoryEntry = AlertHistoryEntry::factory()
        ->for($siteAlert)
        ->create();
    $siteEndpointAlertHistoryEntry = AlertHistoryEntry::factory()
        ->for($siteEndpointAlert)
        ->create();
    AlertHistoryEntry::factory()->create();
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null, $siteEndpoint->siteReport->site);

    $filteredAlertHistoryEntries = $alertHistoryEntryFilter->alertHistoryEntries(AlertHistoryEntry::query())->get();

    expect($filteredAlertHistoryEntries->modelKeys())
        ->toEqualCanonicalizing([$siteAlertHistoryEntry->getKey(), $siteEndpointAlertHistoryEntry->getKey()]);
});

test('subject filter is absent without a subject', function (): void {
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null, null);

    $subjectFilter = $alertHistoryEntryFilter->subjectFilter(AlertHistoryEntry::query(), $this->application()->make(Translator::class));

    expect($subjectFilter)
        ->toBeNull();
});

test('subject filter is filtered on the repository, the server or the site', function (): void {
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null, Repository::factory()->create());

    $subjectFilter = $alertHistoryEntryFilter->subjectFilter(AlertHistoryEntry::query(), $this->application()->make(Translator::class));

    expect($subjectFilter?->parameterNames)
        ->toBe([
            AlertHistoryEntryFilter::REPOSITORY_PARAMETER,
            AlertHistoryEntryFilter::SERVER_PARAMETER,
            AlertHistoryEntryFilter::SITE_PARAMETER,
        ]);
});

test('subject filter holds only the subject, selected by its route parameters', function (): void {
    $repository = Repository::factory()->create();
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null, $repository);

    $subjectFilter = $alertHistoryEntryFilter->subjectFilter(AlertHistoryEntry::query(), $this->application()->make(Translator::class));

    expect($subjectFilter?->options->sole()->queryParameters)
        ->toBe(AlertHistoryEntryFilter::repositoryRouteParameters($repository));
});

test('subject filter counts only the entries of the subject of the chosen entry type', function (): void {
    $repository = Repository::factory()->create();
    [$alertHistoryEntryType, $otherAlertHistoryEntryType] = new Collection(AlertHistoryEntryType::cases())->random(2)->all();
    $repositoryAlert = Alert::factory()
        ->composerProjectWithoutLock()
        ->for($repository, 'subject')
        ->create();
    AlertHistoryEntry::factory()
        ->for($repositoryAlert)
        ->create(['type' => $alertHistoryEntryType]);
    AlertHistoryEntry::factory()
        ->for($repositoryAlert)
        ->create(['type' => $otherAlertHistoryEntryType]);
    AlertHistoryEntry::factory()->create(['type' => $alertHistoryEntryType]);
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, $alertHistoryEntryType, $repository);

    $subjectFilter = $alertHistoryEntryFilter->subjectFilter(AlertHistoryEntry::query(), $this->application()->make(Translator::class));

    expect($subjectFilter?->options->sole()->count)
        ->toBe(1);
});

test('entry types filter counts only the entries of the subject', function (): void {
    $repository = Repository::factory()->create();
    $alertHistoryEntryType = Assert::isInstanceOf(fake()->randomElement(AlertHistoryEntryType::cases()), AlertHistoryEntryType::class);
    $repositoryAlert = Alert::factory()
        ->composerProjectWithoutLock()
        ->for($repository, 'subject')
        ->create();
    AlertHistoryEntry::factory()
        ->for($repositoryAlert)
        ->create(['type' => $alertHistoryEntryType]);
    AlertHistoryEntry::factory()->create(['type' => $alertHistoryEntryType]);
    $alertHistoryEntryFilter = new AlertHistoryEntryFilter(null, null, $repository);

    $entryTypesFilter = $alertHistoryEntryFilter->entryTypesFilter(AlertHistoryEntry::query(), $this->application()->make(Translator::class));

    $entryTypeOption = $entryTypesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($alertHistoryEntryType): bool {
        return $filterOption->queryParameters === AlertHistoryEntryFilter::entryTypeRouteParameters($alertHistoryEntryType);
    });
    expect($entryTypeOption->count)
        ->toBe(1);
});
