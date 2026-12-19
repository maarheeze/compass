<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Database\Connection;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Types\SiteBehind;
use Maarheeze\Compass\Alerts\Types\SiteMissing;
use Maarheeze\Compass\Collections\AlertCheckCollection;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Collections\SiteEndpointCheckCollection;
use Maarheeze\Compass\Collections\SiteEndpointCollection;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\Requests\SiteNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Http\SiteFilter;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteEndpointCheck;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\Filter;
use Maarheeze\Compass\View\SiteNavigationTab;
use Webmozart\Assert\Assert;

test('index contains the sites', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITES));

    $response->assertViewHas('sites', static function (LengthAwarePaginator $viewSites) use ($site): bool {
        return Assert::isInstanceOf($viewSites->sole(), Site::class)->is($site);
    });
});

test('index on a server contains only the sites on that server', function (): void {
    $site = Site::factory()->create();
    Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITES, [SiteFilter::SERVER_PARAMETER => $site->server->name]));

    $response->assertViewHas('sites', static function (LengthAwarePaginator $viewSites) use ($site): bool {
        return Assert::isInstanceOf($viewSites->sole(), Site::class)->is($site);
    });
});

test('index on a php version contains only the sites on that php version', function (): void {
    $site = Site::factory()->create(['php_version' => '8.4']);
    Site::factory()->create(['php_version' => '8.3']);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITES, [SiteFilter::PHP_VERSION_PARAMETER => '8.4']));

    $response->assertViewHas('sites', static function (LengthAwarePaginator $viewSites) use ($site): bool {
        return Assert::isInstanceOf($viewSites->sole(), Site::class)->is($site);
    });
});

test('index contains the server filter of the site filter', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITES, [SiteFilter::SERVER_PARAMETER => fake()->unique()->slug()]));

    $response->assertViewHas('serverFilter', static function (Filter $viewServerFilter) use ($site): bool {
        return $viewServerFilter->options->sole()->queryParameters === [SiteFilter::SERVER_PARAMETER => $site->server->name];
    });
});

test('index contains the php version filter of the site filter', function (): void {
    Site::factory()->create(['php_version' => '8.4']);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITES, [SiteFilter::PHP_VERSION_PARAMETER => '8.3']));

    $response->assertViewHas('phpVersionFilter', static function (Filter $viewPhpVersionFilter): bool {
        return $viewPhpVersionFilter->options->sole()->queryParameters === [SiteFilter::PHP_VERSION_PARAMETER => '8.4'];
    });
});

test('index shows the configured number of sites per page', function (): void {
    $itemsPerPage = fake()->numberBetween(1, 100);
    $this->setConfiguration('compass.items_per_page', $itemsPerPage);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITES));

    $response->assertViewHas('sites', static function (LengthAwarePaginator $viewSites) use ($itemsPerPage): bool {
        return $viewSites->perPage() === $itemsPerPage;
    });
});

test('index on a server keeps the server on the other pages', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITES, [SiteFilter::SERVER_PARAMETER => $site->server->name]));

    $response->assertViewHas('sites', static function (LengthAwarePaginator $viewSites) use ($site): bool {
        return $viewSites->url(2) === route(RouteName::SITES, [
            SiteFilter::SERVER_PARAMETER => $site->server->name,
            'page' => 2,
        ]);
    });
});

test('index runs no more queries for three sites than for one', function (): void {
    $phpVersion = fake()->numerify('8.#');
    Site::factory()->create(['php_version' => $phpVersion, 'repository_url' => fake()->url()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $connection = $this->application()->make(Connection::class);
    $connection->enableQueryLog();
    $this->get(route(RouteName::SITES));
    $queryCountForOneSite = count($connection->getQueryLog());
    Site::factory()
        ->count(2)
        ->create(['php_version' => $phpVersion, 'repository_url' => fake()->url()]);
    $connection->flushQueryLog();

    $this->get(route(RouteName::SITES));

    expect(count($connection->getQueryLog()))
        ->toBeLessThanOrEqual($queryCountForOneSite);
});

test('show contains the site', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $site));

    $response->assertViewHas('site', static function (Site $viewSite) use ($site): bool {
        return $viewSite->is($site);
    });
});

test('show contains the client check of the site', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $siteClientSettings->site));

    $response->assertViewHas('clientCheck', $siteClientSettings->check);
});

test('show contains the automatic client check for a site without client settings', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, Site::factory()->create()));

    $response->assertViewHas('clientCheck', SiteClientSettingsCheck::AUTOMATIC);
});

test('show contains the alerts of the site, newest first', function (): void {
    $site = Site::factory()->create();
    $earlierAlert = Alert::factory()
        ->active()
        ->siteDebugEnabled()
        ->for($site, 'subject')
        ->create(['created_at' => fake()->dateTimeBetween('-2 months', '-1 month')]);
    $laterAlert = Alert::factory()
        ->active()
        ->siteMissing()
        ->for($site, 'subject')
        ->create(['created_at' => fake()->dateTimeBetween('-1 month')]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $site));

    $response->assertViewHas('alerts', static function (AlertCollection $alerts) use ($earlierAlert, $laterAlert): bool {
        return $alerts->count() === 2
            && $alerts->first()?->id->equals($laterAlert->id)
            && $alerts->last()?->id->equals($earlierAlert->id);
    });
});

test('show leaves out the alerts of the endpoints of the site', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    Alert::factory()
        ->active()
        ->siteEndpointDown()
        ->for($siteEndpoint, 'subject')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $siteEndpoint->siteReport->site));

    $response->assertViewHas('alerts', static function (AlertCollection $alerts): bool {
        return $alerts->isEmpty();
    });
});

test('show leaves out the alerts of the site that are marked done', function (): void {
    $site = Site::factory()->create();
    Alert::factory()
        ->siteMissing()
        ->done()
        ->for($site, 'subject')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $site));

    $response->assertViewHas('alerts', static function (AlertCollection $alerts): bool {
        return $alerts->isEmpty();
    });
});

test('show links to the recent alerts of the site', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $site));

    $response->assertViewHas('recentAlertsUrl', route(RouteName::ALERTS, AlertHistoryEntryFilter::siteRouteParameters($site)));
});

test('show loads the assignee of the alerts', function (): void {
    $alert = Alert::factory()
        ->active()
        ->siteMissing()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $alert->subject_id));

    $response->assertViewHas('alerts', static function (AlertCollection $alerts): bool {
        return $alerts->sole()->relationLoaded('assignee');
    });
});

test('show contains the checks of the site that apply', function (): void {
    $site = Site::factory()->create();
    $applicableAlertCheck = AlertCheck::factory()
        ->for($site, 'subject')
        ->create([
            'alert_type_identifier' => new SiteMissing()->identifier(),
            'condition' => fake()->randomElement([ConditionState::ACTIVE, ConditionState::RESOLVED]),
        ]);
    AlertCheck::factory()
        ->for($site, 'subject')
        ->create([
            'alert_type_identifier' => new SiteBehind()->identifier(),
            'condition' => ConditionState::NOT_APPLICABLE,
        ]);
    AlertCheck::factory()
        ->for(Site::factory(), 'subject')
        ->create(['condition' => ConditionState::ACTIVE]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $site));

    $response->assertViewHas(
        'alertChecks',
        static function (AlertCheckCollection $viewAlertChecks) use ($applicableAlertCheck): bool {
            return $viewAlertChecks->sole()->is($applicableAlertCheck);
        },
    );
});

test('show leaves out the checks of the reports of the site', function (): void {
    $siteReport = SiteReport::factory()->create();
    AlertCheck::factory()
        ->for($siteReport, 'subject')
        ->create(['condition' => fake()->randomElement([ConditionState::ACTIVE, ConditionState::RESOLVED])]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $siteReport->site));

    $response->assertViewHas(
        'alertChecks',
        static function (AlertCheckCollection $viewAlertChecks): bool {
            return $viewAlertChecks->isEmpty();
        },
    );
});

test('endpoints contains the reported endpoints of the site with their latest check', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $siteEndpointCheck = SiteEndpointCheck::factory()->create([
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_ENDPOINTS, $siteEndpoint->siteReport->site_id));

    $response->assertViewHas(
        'reportedSiteEndpoints',
        static function (
            SiteEndpointCollection $viewReportedSiteEndpoints,
        ) use (
            $siteEndpoint,
            $siteEndpointCheck,
        ): bool {
            $viewReportedSiteEndpoint = $viewReportedSiteEndpoints->sole();

            return $viewReportedSiteEndpoint->is($siteEndpoint)
                && $viewReportedSiteEndpoint->latestCheck?->is($siteEndpointCheck) === true;
        },
    );
});

test('endpoints contains the latest check of an endpoint path no longer reported as inactive', function (): void {
    $inactiveSiteEndpointCheck = SiteEndpointCheck::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_ENDPOINTS, $inactiveSiteEndpointCheck->site_id));

    $response->assertViewHas(
        'inactiveSiteEndpointChecks',
        static function (
            SiteEndpointCheckCollection $viewInactiveSiteEndpointChecks,
        ) use ($inactiveSiteEndpointCheck): bool {
            return $viewInactiveSiteEndpointChecks->sole()->is($inactiveSiteEndpointCheck);
        },
    );
});

test('show renders the report of the site', function (): void {
    $siteReport = SiteReport::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $siteReport->site));

    $response->assertOk();
});

test('scheduled tasks contains the site', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_SCHEDULED_TASKS, $site));

    $response->assertViewHas('site', static function (Site $viewSite) use ($site): bool {
        return $viewSite->is($site);
    });
});

test('delete deletes a missing site', function (): void {
    $site = Site::factory()->create(['missing_at' => fake()->dateTime()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->delete(route(RouteName::SITE_DELETE, $site));

    $this->assertModelMissing($site);
});

test('delete sends the user back to the dashboard', function (): void {
    $site = Site::factory()->create(['missing_at' => fake()->dateTime()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->delete(route(RouteName::SITE_DELETE, $site));

    $response->assertRedirect(route(RouteName::DASHBOARD));
});

test('delete is not found for a collected site', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->delete(route(RouteName::SITE_DELETE, $site));

    $response->assertNotFound();
});

test('ignore marks a missing site ignored', function (): void {
    $site = Site::factory()->create(['missing_at' => fake()->dateTime()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::SITE_IGNORE, $site));

    expect($site->refresh()->missing_ignored_at)
        ->toBeInstanceOf(CarbonImmutable::class);
});

test('ignore sends the user back to the dashboard', function (): void {
    $site = Site::factory()->create(['missing_at' => fake()->dateTime()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::SITE_IGNORE, $site));

    $response->assertRedirect(route(RouteName::DASHBOARD));
});

test('inspect starts a site inspection run of the site', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $site = Site::factory()->create();
    SiteReport::factory()->create(['site_id' => $site->id]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::SITE_INSPECT, $site));

    $this->assertDatabaseHas(Run::class, [
        'subject_type' => $site->getMorphClass(),
        'subject_id' => $site->id,
        'task' => TaskType::SITE_REPORTS,
    ]);
});

test('inspect sends the user back to the site', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::SITE_INSPECT, $site));

    $response->assertRedirect(route(RouteName::SITE, $site));
});

test('inspect answers a request for json with an empty accepted', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->postJson(route(RouteName::SITE_INSPECT, $site));

    $response->assertNoContent(Response::HTTP_ACCEPTED);
});

test('show links the alerts to their live url', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $site));

    $response->assertViewHas('alertsLiveUrl', route(RouteName::LIVE_SITE_ALERTS, $site));
});

test('alerts renders the subject alerts', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_ALERTS, Site::factory()->create()));

    $response->assertViewIs('compass::components.subject-alerts');
});

test('alerts contains the alerts of the site that are not done', function (): void {
    $site = Site::factory()->create();
    $alert = Alert::factory()
        ->active()
        ->for($site, 'subject')
        ->create();
    Alert::factory()
        ->done()
        ->for($site, 'subject')
        ->create();
    Alert::factory()
        ->active()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_ALERTS, $site));

    $response->assertViewHas('alerts', static function (AlertCollection $viewAlerts) use ($alert): bool {
        return $viewAlerts->sole()->is($alert);
    });
});

test('alerts links the alerts to their live url', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_ALERTS, $site));

    $response->assertViewHas('liveUrl', route(RouteName::LIVE_SITE_ALERTS, $site));
});

test('show links the reports to their live url', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE, $site));

    $response->assertViewHas('reportsLiveUrl', route(RouteName::LIVE_SITE_REPORTS, $site));
});

test('reports renders the site reports', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_REPORTS, Site::factory()->create()));

    $response->assertViewIs('compass::components.site-reports');
});

test('reports contains the site', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_REPORTS, $site));

    $response->assertViewHas('site', static function (Site $viewSite) use ($site): bool {
        return $viewSite->is($site);
    });
});

test('reports loads the report of the site', function (): void {
    $siteReport = SiteReport::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_REPORTS, $siteReport->site));

    $response->assertViewHas('site', static function (Site $viewSite): bool {
        return $viewSite->relationLoaded('report');
    });
});

test('reports contains the client check of the site', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_REPORTS, $siteClientSettings->site));

    $response->assertViewHas('clientCheck', $siteClientSettings->check);
});

test('reports links the reports to their live url', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_REPORTS, $site));

    $response->assertViewHas('liveUrl', route(RouteName::LIVE_SITE_REPORTS, $site));
});

test('tabs render the site tabs', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_TABS, Site::factory()->create()));

    $response->assertViewIs('compass::components.site-tabs');
});

test('tabs hand over the active site navigation tab of the url', function (): void {
    $site = Site::factory()->create();
    $activeSiteNavigationTab = Assert::isInstanceOf(fake()->randomElement(SiteNavigationTab::cases()), SiteNavigationTab::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_TABS, [$site, SiteNavigationTabsRequest::ACTIVE_PARAMETER => $activeSiteNavigationTab->value]));

    $response->assertViewHas('activeSiteNavigationTab', $activeSiteNavigationTab);
});

test('tabs hand over no active site navigation tab without one in the url', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_TABS, Site::factory()->create()));

    $response->assertViewHas('activeSiteNavigationTab', static function (?SiteNavigationTab $activeSiteNavigationTab): bool {
        return $activeSiteNavigationTab === null;
    });
});

test('tabs reject an unknown active tab', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_SITE_TABS, [Site::factory()->create(), SiteNavigationTabsRequest::ACTIVE_PARAMETER => fake()->uuid()]));

    $response->assertInvalid(SiteNavigationTabsRequest::ACTIVE_PARAMETER);
});
