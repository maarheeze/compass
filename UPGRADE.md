# Upgrade guide

What to change when upgrading to the next major version, newest first.

## 3.x to 4.0

### One site report alert

`SiteReportNotAsRequired` replaces `SiteReportIncorrect` and
`SiteReportUnauthorised`: replace them where your own code uses them.
`php artisan migrate` carries the open alerts over. If you override the
package's translations, move the `alert-type` labels of the old identifiers to
`site-report-not-as-required`.

### One Composer alert

`ComposerNotAsRequired` replaces `ComposerLibraryWithLock`,
`ComposerProjectWithoutLock`, `ComposerTypeMissing` and `ComposerTypeUnknown`:
replace them where your own code uses them. `php artisan migrate` carries the
open alerts over. If you override the package's translations, move the
`alert-type` labels of the old identifiers to `composer-not-as-required`.

### One Dependabot alert per ecosystem

`DependabotComposerNotAsRequired` and `DependabotNpmNotAsRequired` replace
`DependabotComposerMissing`, `DependabotComposerConfigDiffers`,
`DependabotNpmMissing` and `DependabotNpmConfigDiffers`: replace them where
your own code uses them. `php artisan migrate` carries the open alerts over.
If you override the package's translations, move the `alert-type` labels and
explanations of the old identifiers to `dependabot-composer-not-as-required`
and `dependabot-npm-not-as-required`.

### `reason` added to `ConditionObservation`

An evaluator of your own hands over what caused an active condition, an
`AlertReason`, or null, as the new argument `reason` of `ConditionObservation`,
between `condition` and `observedAt`.

### Notifications subscribed to per level

Users now subscribe to an alert level instead of to alert types, and
`php artisan migrate` removes the existing subscriptions: every user chooses
again on the settings page.

### Server monitor alerts per monitor

"Server monitor alert" is now raised per Forge monitor instead of per server.
`php artisan migrate` removes the alerts raised per server; the next monitors
run raises them again per monitor.

### `group()` removed from `AlertType`

Remove `group()` from an installation's own alert types. `AlertTypeGroup` is
removed with it.

### `priority` added to `CollectedIssue`

A driver of your own that collects issues hands over the issue's priority, an
`IssuePriority`, or null, as the new argument `priority` of `CollectedIssue`,
between `type` and `sourceUrl`.

### `serverOperatingSystem` added to `CollectedSite`

A driver of your own that collects sites hands over the operating system of
the site's server, or null, as the new argument `serverOperatingSystem` of
`CollectedSite`, between `serverIpAddress` and `latestDeployment`.

### PHP version handed over as major and minor

A driver of your own that collects sites hands over the `phpVersion` of
`CollectedSite` as the major and minor version, such as `8.4`.
`php artisan migrate` clears the PHP versions stored in Forge's form, such as
`php84`, until the next sites run collects them again.

### Compass client 5.0 for the log entry alerts

The new "Site log entry" alerts need `maarheeze/compass-client-laravel` 5.0: a
site with an older client reports no log entries and raises none of them.

### Endpoint down after two failed checks

"Endpoint down" now opens once an endpoint has failed `endpoint_down_checks`
checks in a row, 2 by default, instead of at its first failed check. Set
`COMPASS_ENDPOINT_DOWN_CHECKS=1` to keep raising it at the first one.

### Component removed

Remove `notification-channel-checkbox` from overridden templates. Its class,
`NotificationChannelCheckbox`, is removed with it.

### Translation keys removed

If you override the package's translations, remove `alert-type-group`, the
whole file, and `scheduler-health.NOT_RUNNING`, which `NEVER_RAN` and
`OVERDUE` replace.

## 2.x to 3.0

### Let the queue finish before upgrading

Stop the scheduler and let the queue workers finish their jobs before you
deploy 3.0. The site inspection jobs have changed, so one queued by 2.x fails
under 3.0.

### Compass client moved out of the sources

The client is no longer a source: whether a site is asked for its report is
decided by its own client check. Remove the `compass-client` source from
`sources` in a published `config/compass.php`; one left there is ignored.
Add the `client` section in its place, moving over the source's `path` as
`default_path`, its `scheduler_grace_minutes` and its `site_reports` schedule:

```php
'client' => [
    'default_path' => '/_compass',
    'schedule' => \Maarheeze\Compass\Collector\ScheduleFrequency::HOURLY,
    'scheduler_grace_minutes' => 10,
],
```

The inspections are now the `compass:sites-inspect` command. Run
`php artisan migrate` too: a site keeps one report and one set of client
settings, the most recently updated, and the runs of the `site_reports`
collector become runs of the "Site reports" task.

The `site_reports` collector type is removed with it, and so are the
`SiteReportsCollector` contract and `CompassClientDriver`: a driver of your own
can no longer deliver site reports. The client classes moved from
`Collector\Drivers\CompassClient` to `Collector\SiteReports\Client`.
`ClientIncompatible` and `ClientNotInstalled` are replaced by `ClientIncorrect`
and `ClientUnknown`, and `ClientSourceRouteParameter` is removed.

A site's client check is automatic until it is set otherwise. Automatic asks a
site only when its repository's `composer.lock` has the client, so a site
whose repository Compass does not collect is no longer asked. To keep
inspecting such a site, set its client check to enabled.

`Site::reports()` is now `Site::report()`, which holds one report or null, and
`SiteReport::$source` is removed. `SiteReportCollection::hasMaintenanceModeOn()`
and `SiteEndpointCollection::up()` are removed. `site-report-details` no longer
hands over `$clientPath`.

### Compass client 4.1.0 or later needed

Compass trusts only an answer that carries the `X-Compass-Client` header, which
`maarheeze/compass-client-laravel` sends from 4.1.0 on. Update the client on
your sites: a site with an older client shows its client as unknown and raises
no client alerts. "Site report incompatible" is now "Site report incorrect":
`SiteReportIncompatible` is renamed `SiteReportIncorrect`, and
`php artisan migrate` renames its alerts, checks and notification
subscriptions.

The cases of `SiteReportStatus` are renamed: `INSTALLED` is now `OK`,
`INCOMPATIBLE` is now `INCORRECT`, and `NOT_INSTALLED` is gone, next to the new
`UNKNOWN`. `php artisan migrate` sets the stored reports that were installed,
incompatible or not installed to unknown until the site is inspected again;
an unauthorised report stays unauthorised. On `CollectedSiteReport`,
`installed()` is now `ok()` and `incompatible()` is now `incorrect()`, and
`notInstalled()` is replaced by `unknown()`.

### Client settings kept once per site

`ClientSiteSettings` is renamed `SiteClientSettings`, and a site has one,
instead of one per source. `ClientSiteSettingsController` is renamed
`SiteClientSettingsController`, `UpdateClientSiteSettingsRequest` is renamed
`UpdateSiteClientSettingsRequest`, and `ClientSiteSettingsCollection` is
removed. The routes `compass.site.client-settings.edit` and
`compass.site.client-settings.update` take the site only, and the components
`client-site-settings-form` and `client-site-settings-edit-link` are renamed
`site-client-settings-form` and `site-client-settings-edit-link`.

### Site key moved into the client settings

A site's `key` is now kept in its `SiteClientSettings` instead of on `Site`;
`php artisan migrate` moves the keys over. Read `$site->clientSettings?->key`
instead of `$site->key`. The key is edited on the client settings page, so the
site edit page is removed: the routes `compass.site.edit` and
`compass.site.update`, their `RouteName` cases `SITE_EDIT` and `SITE_UPDATE`,
the components `site-form` and `site-edit-link`, the view `sites/edit` and
`UpdateSiteRequest` are gone.

### Composer package pages moved

The Composer package pages moved from `/packages/{name}` to
`/packages/composer/{name}`. Use the routes `compass.composer-package` and
`compass.composer-package.version` instead of `compass.package` and
`compass.package.version`, and the `RouteName` cases `COMPOSER_PACKAGE` and
`COMPOSER_PACKAGE_VERSION` instead of `PACKAGE` and `PACKAGE_VERSION`.
`PackageController` and `PackageVersionController` are renamed
`ComposerPackageController` and `ComposerPackageVersionController`.
`PackageSection` moved from `Collector\Composer` to `Collector`, and the
package components moved under `composer.`, such as
`composer.package-versions`; `package-projects` is now `composer.package-locks`.
`composer.package-row` moved the other way and is now `package-row`. The
views `packages/show` and `packages/version` are now `composer-packages/show`
and `composer-packages/version`. `package-usage-row` takes a
`dependency-type`, which may be null, and hands over `$kind`.
`PackageUsageFinder::findLockedPackagesOfProjects()` is renamed
`findLockedPackages()`.

### Repository and site pages split into tabs

A repository and a site page now show their issues, pull requests, sites,
files, endpoints and scheduled tasks on tabs of their own, each with its own
route, such as `compass.repository.files` and `compass.site.endpoints`. If you
override `repositories.show` or `sites.show`, start again from the new views.

### Deployments moved off the sites

A site's latest deployment is now a `Deployment` of its own, reached through
`$site->latestDeployment`, which is null for a site never deployed. Read
`$site->latestDeployment->status`, `commit_hash`, `started_at` and `ended_at`
instead of `deployment_status`, `deployed_commit_hash`,
`deployment_started_at` and `deployment_ended_at`, which `php artisan migrate`
moves into the deployments and drops from the sites. `Site::hasDeployment()`
is removed, and `Site::latestDeploymentTime()` is now
`$site->latestDeployment->time()`.

A driver of your own that collects sites hands over the latest deployment as
one `CollectedDeployment`, or null for a site never deployed, in place of the
last four arguments of `CollectedSite`: `deploymentStatus`,
`deployedCommitHash`, `deploymentStartedAt` and `deploymentEndedAt`.

### `packageLockVersion` added to `CollectedRepository`

A driver of your own that collects repositories hands over the version of the
repository's `package-lock.json`, or null, as the new argument
`packageLockVersion` of `CollectedRepository`, between `packageJsonVersion` and
`dependabotYmlVersion`. When it hands over a `package.json` or
`package-lock.json` version, Compass collects that file through the driver, so
the driver implements `NpmFilesCollector`; otherwise it hands over null for
both.

### "Dependabot missing for Composer" only with a `composer.lock`

"Dependabot missing for Composer" now applies only to a project with a
`composer.lock`. An open alert of it on a project without one stays open until
a file of that repository changes; mark it done to clear it.

### Items per page default raised to 15

If you did not publish `items_per_page`, the lists now show 15 items a page
instead of 10. Set `COMPASS_ITEMS_PER_PAGE=10` to keep 10.

### History older than 30 days removed

Once a day, Compass now removes the endpoint checks and runs created, and the
alerts marked done, longer ago than `history_days`, 30 by default. To keep more,
set `COMPASS_HISTORY_DAYS` before you deploy 3.0.

### `CollectorSchedule` removed

`CollectorSchedule` is removed, without a replacement.

### Components removed

Remove these from overridden templates: `alert-check-state-count-badge`,
`deployment-status-badge`, `site-link`, `site-report-not-checked-badge` and
`site-report-status-badge`. Their classes, and `AlertCheckStateCount` and its
collection, and `AlertCheckCollection::stateCounts()`, are removed with them.
`site-queue-worker-fact` and
`site-scheduler-fact` no longer hand over a `$badgeType`, `site-endpoint-table`
no longer hands over its up and down counts, and `alert-check-table` no longer
hands over its state counts.

### Translation keys removed

If you override the package's translations, remove these keys, which are no
longer used:

- `alert-check-state-count`, the whole file
- `alert-type.site-report-incompatible`
- `collector-type.SITE_REPORTS`
- `composer.composer_json_none`, `composer.composer_lock_none`,
  `composer.development_count`, `composer.package_count` and
  `composer.production_count`
- `package`, the whole file: its keys moved to `composer-package`, renamed to
  `locked_by`, `required_by`, `no_locking_repository` and
  `no_requiring_repository`
- `client-site-settings`, the whole file: it is now `site-client-settings`,
  without `default`
- `site-report-status.INCOMPATIBLE`, `site-report-status.INSTALLED` and
  `site-report-status.NOT_INSTALLED`
- `site-report.details` and `site-report.source`
- `site.cancel`, `site.edit`, `site.endpoints_down`, `site.endpoints_up`,
  `site.key`, `site.key_hint`, `site.save` and `site.settings_explanation`

`site-report.client_install_notice` has new text: update an overridden copy.

## 1.x to 2.0

### Let the queue finish before upgrading

Stop the scheduler and let the queue workers finish their jobs before you
deploy 2.0. Queued jobs are stored with their class name, and some job classes
have moved, so a job queued by 1.x fails under 2.0 and leaves its run running.

### Badge components hand over their type as a property

In an overridden badge template, read `$badgeType` instead of calling
`$badgeType()`, and `$state` instead of `$state()` in `alert-state-badge` and
`alert-check-state-badge`. `DeploymentStatusBadgeType` and
`SiteReportStatusBadgeType` are removed: their badge works out its type itself.
The badge now refuses a `type` that names no `BadgeType`, instead of rendering
uncoloured.

`deployment-state-badge` takes a `deployment-state` instead of a `site`, and
`missing-label` a `missing-state` instead of a `subject`; neither renders
itself away any more, so check `hasBadge()` on the state before drawing one.
`site-title` and `subject-name` are now component classes: an overridden
template reads `$deploymentState` and `$missingState` from them.

### Client settings moved off the site reports

A site's own client `path` is now kept in `ClientSiteSettings`, per site and
source, instead of on `SiteReport`, which no longer has a `path`;
`php artisan migrate` moves the paths over. Its edit page moved with it:
use the routes `compass.site.client-settings.edit` and
`compass.site.client-settings.update`, taking the site and the source, instead
of `compass.site.report.edit` and `compass.site.report.update`, and the
components `client-site-settings-form` and `client-site-settings-edit-link`
instead of `site-report-form` and `site-report-edit-link`.

### Servers moved off the sites

A site's server is now a `Server` of its own, linked through `server_id`. Read
`$site->server->name`, `$site->server->ip_address` and
`$site->server->external_id` instead of `server_name`, `server_ip_address` and
`server_external_id`, which `php artisan migrate` moves into the servers and
drops from the sites.

### `resolvesAutomatically()` added to `AlertType`

Add `resolvesAutomatically(): bool` to an installation's own alert types,
returning `true` for a type whose alerts resolve when its evaluator observes
the condition gone, as every alert type did before.

### Membership check schedule added to the config

Add the schedule of the membership check to `authentication` in a published
`config/compass.php`, since a published `authentication` replaces Compass's
own:

```php
'membership_check' => [
    'schedule' => \Maarheeze\Compass\Collector\ScheduleFrequency::DAILY,
],
```

Run `php artisan migrate` too: users get a `signed_out_at` column.

### `repository-group-list` component removed

Replace `<x-compass::repository-group-list>` with `<x-compass::repository-list>`.
The `RepositoryGroup` class is removed with it: repositories are now listed on
one paginated list instead of grouped.

### Count attributes removed from the list components

Remove `open-count` from `issue-list` and `pull-request-list`,
`repository-count` from `repository-list` and `site-count` from `site-list`.
The lists no longer show a count badge.

### `url` renamed to `source_url`

Read `source_url` instead of `url` on `Repository`, `Issue` and `PullRequest`,
and allow for null.

### `number` replaced by `external_reference`

Read `external_reference` instead of `number` on `Issue` and `PullRequest`. It
holds the reference as the provider writes it, such as `owner/repository#123`,
and is filled at the next collect: until then it holds the bare number. The
`issue-reference` component takes `external-reference` instead of `number`.

### `DISPLAY_ORDER` replaced by `displayOrder()`

Call `RepositoryKind::displayOrder()` and `RepositoryVisibility::displayOrder()`
instead of reading their `DISPLAY_ORDER` constant.

### Translation keys removed

If you override the package's translations, remove these keys, which are no
longer used:

- `issue.open_count`
- `pull-request.open_count`
- `repository.libraries`, `repository.other`, `repository.projects` and
  `repository.repository_count`
- `site.site_count`

### `issue_types` added to the `github` source

To give issues a type, add
`'issue_types' => ['Bug' => IssueType::BUG, 'Feature' => IssueType::FEATURE, 'Task' => IssueType::TASK]`
to a `github` source, mapping the names of your organisation's issue types onto
Compass's. Left out, no issue has a type, and `issue_type_order` has nothing to
order by.

### `issue_type_order` added

To show some issue types first on the issue lists, in that order, add
`'issue_type_order' => [IssueType::BUG, IssueType::FEATURE]` to your published
`config/compass.php`. Left out, it is empty and every list shows the oldest
opened issue first.

### High and low queues added

Runs now go on a queue by priority. To have a run started by hand, or asked
for by a site, go first, set `COMPASS_HIGH_QUEUE` and `COMPASS_LOW_QUEUE` and
start the worker with the high queue before the default queue and the low
queue after it, as in `--queue=high,default,low`. Left unset, every run stays
on the default queue.

### `requests_per_minute` added to the `github` and `forge` sources

Add `'requests_per_minute' => 60` to a `github` and a `forge` source. Compass
sends at most that many requests a minute to the source, and a job that would
go over waits instead of failing. A source without it cannot be collected.

### Collector managers replaced by `SourceDrivers`

If you added a provider, register its driver once with
`SourceDrivers::extend('gitlab', fn (Container $container, SourceConfig $sourceConfig) => new GitLabDriver(...))`
instead of extending a `*CollectorManager` per kind; the managers are removed.
The driver is one class implementing every collector contract the provider
can deliver, such as `RepositoriesCollector` and `IssuesCollector`. The
built-in collectors are replaced by `GitHubDriver`, `ForgeDriver` and
`CompassClientDriver`.

### `scheduler_grace_minutes` added to the `compass-client` source

Add `'scheduler_grace_minutes' => 10` to a `compass-client` source. A source
without it cannot inspect sites.
