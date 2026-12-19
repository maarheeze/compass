# maarheeze/compass

**A self-hosted status dashboard for your repositories and the sites they deploy to**

Compass answers, in one place, what is otherwise a round of clicking through every repository and every server: what the latest commit is, what is actually deployed, whether that deployment succeeded, what a project depends on, which issues and pull requests are open, and which sites are up. It collects this on a schedule, raises an alert for what needs attention, and lets the team assign, mute and close those alerts. Members of the organisation sign in with GitHub.

Compass is read-only: it never changes anything at its sources.

## Installation

```bash
composer require maarheeze/compass
php artisan vendor:publish --tag=compass-config
php artisan migrate
```

Compass runs on the Laravel scheduler and queue. Everything else is set in `config/compass.php`.

A run someone starts by hand, or a site asks for, should not wait behind the scheduled runs. Set a high and a low queue, and start the worker with the high queue before the default queue and the low queue after it:

```dotenv
COMPASS_HIGH_QUEUE=high
COMPASS_LOW_QUEUE=low
```

```bash
php artisan queue:work --queue=high,default,low
```

Without them, every run goes on the default queue.

Upgrading from an earlier major version: see [UPGRADE.md](UPGRADE.md) for what changed and what to do.

Import Compass's JavaScript in the host's `resources/js/app.js`, after Echo if the host has it:

```js
import '../../vendor/maarheeze/compass/resources/js/compass.js';
```

The sites Compass monitors can install [maarheeze/compass-client-laravel](https://github.com/maarheeze/compass-client-laravel) to report their debug mode, environment, maintenance mode and endpoints; see [Compass client](#compass-client).

## Signing in

People sign in with their GitHub account. Register an OAuth App under the organisation's developer settings on GitHub, with as its callback URL the host's address followed by `/auth/github/callback`, after `COMPASS_PATH` when Compass is not served from the root:

```
https://compass.example.com/auth/github/callback
```

Then set its credentials and the organisation whose members may sign in:

```dotenv
GITHUB_CLIENT_ID=
GITHUB_CLIENT_SECRET=
COMPASS_GITHUB_ORGANISATION=
```

Only active members of that organisation get in, and only with a verified email address on their GitHub account. Compass asks for the `read:org` and `user:email` scopes; an organisation that restricts OAuth App access has to approve the app first. A sign-in lasts `COMPASS_REMEMBER_MINUTES` after the last visit, a day by default, so people who keep using Compass stay signed in. Membership is checked when signing in, and again on the schedule of `authentication.membership_check.schedule` in `config/compass.php`, daily by default. Someone who has left the organisation, or revoked Compass's access on GitHub, is signed out at the next check. When GitHub does not answer, the check leaves them signed in and shows as failed on the runs page.

## Live updates

With broadcasting set up on the host, Compass pages update themselves while open and show runs and alerts in toasts as they happen:

```bash
php artisan install:broadcasting
```

This brings Reverb and Echo; keep the Reverb server running next to the queue. The broadcasting auth route must stay behind the `web` middleware only, as `install:broadcasting` sets it: Compass signs its users in on a guard of its own, which the host's `auth` middleware refuses.

A toast waits for the jobs queued before it. To have even a single worker take Compass's broadcasts first, set `COMPASS_BROADCAST_QUEUE=broadcasts` and start the worker with `--queue=broadcasts,default`, or `--queue=broadcasts,high,default,low` with the high and low queues.

Without broadcasting, Compass works the same without live updates. Its events still queue broadcast jobs, which the `null` broadcaster drops.

## History

Compass keeps the endpoint checks, the runs and the alerts marked done for `COMPASS_HISTORY_DAYS` days, 30 by default. Once a day, `compass:history-prune` removes what is older; an alert that is not done stays, however old. An endpoint's "online since" reaches back no further than that.

## Endpoint down

An endpoint raises "Endpoint down" only once `COMPASS_ENDPOINT_DOWN_CHECKS` checks in a row have failed, 2 by default. After a failed check below that number, the endpoint is checked again `COMPASS_ENDPOINT_RECHECK_MINUTES` later, 1 by default, instead of at its own frequency, so a single connection hiccup is recorded without raising the alert. A 503 while the site reports maintenance mode is not a failure, and the failures in a row start again after it.

## Site behind

A site whose deployed commit is behind its repository's latest commit raises "Site behind" only once that commit is older than `COMPASS_BEHIND_GRACE_MINUTES`, 60 by default. Every new commit restarts the grace, so merging a series of pull requests raises the alert once the merging stops.

## Slack

Compass can post every alert that opens to one Slack channel, on top of the mail people subscribe to. Create an incoming webhook in a Slack app for that channel, and set its URL and the level from which alerts are posted, `critical`, `warning` or `notice`:

```dotenv
COMPASS_SLACK_WEBHOOK_URL=https://hooks.slack.com/services/...
COMPASS_SLACK_ALERT_LEVEL=critical
```

Without both, Slack stays off.

## Brand

The header and the sign-in page show the application name (`APP_NAME`). To show a logo instead, override the brand view in `resources/views/vendor/compass/components/brand.blade.php`:

```blade
<img src="{{ asset('images/logo.svg') }}" alt="{{ $applicationName }}" class="h-6">
```

## Collectors

Compass collects from the sources listed under `sources` in `config/compass.php`, which ships empty. The collectors below are included, and each is optional: one runs only when a source using it is listed. Each comes with a full example of its source.

### GitHub

Collects the repositories of an organisation, with their latest commit, composer, npm and Dependabot files, open issues, pull requests and Dependabot security alerts, the Actions runs that failed, and whether Dependabot security updates are on. Alerts on composer setups that need a look, missing Dependabot coverage, Dependabot entries that break the `dependabot` rules, failed Dependabot updates, Dependabot security updates that are off, open security alerts and repositories that disappeared.

```php
'sources' => [
    'github' => [
        'driver' => 'github',
        'organisation' => env('COMPASS_GITHUB_ORGANISATION'),
        'token' => env('COMPASS_GITHUB_TOKEN'),
        'requests_per_minute' => 60,
        'issue_types' => [
            'Bug' => IssueType::BUG,
            'Feature' => IssueType::FEATURE,
            'Task' => IssueType::TASK,
        ],
        'issue_priorities' => [
            'field' => 'Priority',
            'options' => [
                'Urgent' => IssuePriority::URGENT,
                'High' => IssuePriority::HIGH,
                'Medium' => IssuePriority::MEDIUM,
                'Low' => IssuePriority::LOW,
            ],
        ],
        'schedule' => [
            'repositories' => ScheduleFrequency::HOURLY,
            'issues' => ScheduleFrequency::HOURLY,
            'pull_requests' => ScheduleFrequency::HOURLY,
            'workflow_runs' => ScheduleFrequency::DAILY,
            'security_alerts' => ScheduleFrequency::DAILY,
            'dependabot_security_updates' => ScheduleFrequency::DAILY,
        ],
    ],
],
```

The source signs in with `token`, a personal access token, or as a GitHub App instead. An App is needed for `dependabot_security_updates`, since GitHub shows that setting only with admin access, which an App gets without any user being an admin. Create the App under the organisation's Settings → Developer settings → GitHub Apps, without a webhook, installable only on the organisation, with read-only repository permissions for Actions, Administration, Contents, Dependabot alerts, Issues, Metadata and Pull requests. Generate a private key, install the App on all repositories, and replace `token` with:

```php
'app_id' => env('COMPASS_GITHUB_APP_ID'),
'installation_id' => env('COMPASS_GITHUB_INSTALLATION_ID'),
'private_key' => env('COMPASS_GITHUB_PRIVATE_KEY'),
```

With `app_id` set, `token` is not used: remove it, and revoke the personal access token on GitHub.

`private_key` holds the key itself: in `.env` between double quotes, or read from the `.pem` file with `file_get_contents()`. The installation ID is the number at the end of the installation's page address. Compass asks GitHub for a token of the installation, which lasts an hour, and keeps it in the cache until shortly before it expires.

`issue_types` maps the names of the organisation's issue types onto Compass's types: `IssueType::BUG`, `IssueType::FEATURE` and `IssueType::TASK`. An issue whose type is not listed, or that has no type, has no type in Compass. Left out, no issue has a type.

`issue_priorities` names the organisation's priority issue field, `Priority` unless it was renamed, and maps its options onto Compass's priorities: `IssuePriority::URGENT`, `IssuePriority::HIGH`, `IssuePriority::MEDIUM` and `IssuePriority::LOW`. An issue whose option is not listed, or that has none, has no priority in Compass. Left out, no issue has a priority.

`requests_per_minute` caps the requests Compass sends to GitHub a minute, REST and GraphQL together. A job that would go over waits until the minute has room, and so does a job GitHub answers with its rate limit, for as long as GitHub asks.

`workflow_runs` looks at the Actions runs that failed since its previous check: each check covers the interval of its schedule plus an hour, so it has to be in the schedule, and `compass:collect` refuses it without one. A failed Dependabot update raises an alert that stays until someone marks it done, since a later successful run does not prove the failure was fixed. The alert links to the repository's Dependabot updates page on GitHub. For the workflow runs the token needs to read Actions: a classic token's `repo` scope covers it, and a fine-grained token needs the Actions permission, read-only.

`dependabot_security_updates` reads per repository whether Dependabot security updates are enabled, disabled or paused; a repository without Dependabot alerts has them disabled. A repository whose security updates are disabled or paused raises an alert, which resolves once they are enabled. GitHub answers this only with admin access to the repository: sign in as a GitHub App with the Administration permission, read-only. A token works only when its user has admin access to every repository.

`security_alerts` reads the open Dependabot security alerts of the whole organisation. GitHub answers this only to a GitHub App with the Dependabot alerts permission, read-only, or to a token with the `security_events` scope whose user is an owner or security manager of the organisation. An App installed before this collector existed asks the organisation to approve the new permission first.

`dependabot` in `config/compass.php` holds the Laravel validation rules each entry of a `dependabot.yml` must pass, per package ecosystem, keyed in dot notation like a form request. It ships empty; an ecosystem left out is not checked. Only the entries that cover the default branch are checked: one without a `target-branch`, or whose `target-branch` is the default branch. The rules are checked for every repository after each repositories run, and whenever a repository's `dependabot.yml` changes. Write each rule as a string, not as a rule object such as `Rule::in()`, so `config:cache` keeps working. A rule on a `*` key holds for every item of the list. For example, to keep npm updates weekly or monthly and never let them touch indirect dependencies:

```php
'dependabot' => [
    'npm' => [
        'directory' => 'required|in:/',
        'schedule.interval' => 'required|in:weekly,monthly',
        'groups.js-minor-and-patch.update-types' => 'required|array|contains:minor,patch',
        'allow.*.dependency-type' => 'not_in:all',
        'ignore' => 'prohibited',
    ],
],
```

### Laravel Forge

Collects the sites of a Forge organisation, with what is deployed and how that deployment went, their domains and the state of their queue workers, and the monitors of their servers. Alerts on sites that are behind their repository, deployments that are overdue, sites that disappeared and servers with a monitor in alert.

The token needs the scopes `server:view`, for the sites, their queue workers and the server monitors, and `site:meta`, for their domains.

```php
'sources' => [
    'forge' => [
        'driver' => 'forge',
        'organisation' => env('COMPASS_FORGE_ORGANISATION'),
        'token' => env('COMPASS_FORGE_TOKEN'),
        'requests_per_minute' => 60,
        'auto_deploy_grace_minutes' => 5,
        'server_pattern' => '/.*/',
        'schedule' => [
            'sites' => ScheduleFrequency::HOURLY,
            'site_processes' => ScheduleFrequency::DAILY,
            'server_monitors' => ScheduleFrequency::DAILY,
        ],
        'monitors' => [
            ['type' => ServerMonitorType::DISK, 'operator' => ServerMonitorOperator::GTE, 'threshold' => 80],
        ],
    ],
],
```

`monitors` lists the Forge monitors every server must have, each with its type, operator and threshold, and Compass alerts on a server that lacks one. Without it, no monitor is required.

`requests_per_minute` caps the requests Compass sends to Forge a minute. A job that would go over waits until the minute has room, and so does a job Forge answers with too many requests, for as long as Forge asks.

### Compass client

Install [maarheeze/compass-client-laravel](https://github.com/maarheeze/compass-client-laravel) on a site to report what cannot be seen from outside: debug mode, the environment, maintenance mode, the endpoints to monitor, the scheduled tasks with when the scheduler last ran, the queue driver, and, from client 5.0 on, when the site last logged an entry at each alert level. An older client reports less, and what it does not report shows as unknown. Compass checks those endpoints, and alerts on a site in debug mode, a site not in production, a site reachable on a Forge domain outside maintenance mode, an endpoint that is down, a client that refuses Compass's key, a client whose report cannot be read, and a new entry in the site's log at a level its client counts, which stays open until it is marked done. Which log entries count, and at which level, is set in the client's own config.

Compass recognises the client by the `X-Compass-Client` header it sends from version 4.1.0 on. A site with an older client, or none, shows its client as unknown, and raises no client alerts.

A site without a deployment is never asked for its report. A site whose repository Compass collects is only asked when that repository's `composer.lock` has the client; any other deployed site is always asked. That is the automatic client check; a site's client settings can instead set it to enabled, always asked, or disabled, never asked, which also deletes what the site reported.

The client needs no source: Compass inspects the sites on the schedule of the `client` section in `config/compass.php`, hourly by default:

```php
'client' => [
    'default_path' => '/_compass',
    'schedule' => ScheduleFrequency::HOURLY,
    'scheduler_grace_minutes' => 10,
],
```

`default_path` is where on a site the client answers, unless the site's client settings give a path of its own. `scheduler_grace_minutes` is how long ago the scheduler may have last run, at the moment of a report, before it counts as not running.

## Licence

MIT
