<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\ScheduleFrequency;
use Webmozart\Assert\Assert;

return [

    /*
    |--------------------------------------------------------------------------
    | Path
    |--------------------------------------------------------------------------
    |
    | The URI prefix the dashboard is served under. "/" serves it from the
    | root of the application.
    |
    */

    'path' => env('COMPASS_PATH', '/'),

    /*
    |--------------------------------------------------------------------------
    | Log channel
    |--------------------------------------------------------------------------
    |
    | The log channel the collector writes what it did to: an info line when
    | a collector starts and ends, and at debug level a trace of everything
    | it does, including each request and its answer.
    | Null writes to the default channel of the application.
    |
    */

    'log_channel' => env('COMPASS_LOG_CHANNEL'),

    /*
    |--------------------------------------------------------------------------
    | Broadcast queue
    |--------------------------------------------------------------------------
    |
    | The queue the live updates are broadcast from. A worker that takes
    | this queue first, as in --queue=broadcasts,default, shows a toast as
    | soon as the job it is running is done.
    | Null broadcasts from the default queue of the connection.
    |
    */

    'broadcast_queue' => env('COMPASS_BROADCAST_QUEUE'),

    /*
    |--------------------------------------------------------------------------
    | High and low queues
    |--------------------------------------------------------------------------
    |
    | The queues a run's jobs go on besides the default queue. A run a person
    | starts, or a site asks for, goes on the high queue; a scheduled run of
    | the repositories collector, a large fan-out, goes on the low queue;
    | every other scheduled run goes on the default queue. A worker started
    | with --queue=high,default,low takes them in that order.
    | Null puts those runs on the default queue of the connection.
    |
    */

    'high_queue' => env('COMPASS_HIGH_QUEUE'),
    'low_queue' => env('COMPASS_LOW_QUEUE'),

    /*
    |--------------------------------------------------------------------------
    | Display timezone
    |--------------------------------------------------------------------------
    |
    | The timezone dates and times are shown in.
    |
    */

    'display_timezone' => env('COMPASS_DISPLAY_TIMEZONE', 'Europe/Amsterdam'),

    /*
    |--------------------------------------------------------------------------
    | Display date and time format
    |--------------------------------------------------------------------------
    |
    | The PHP date format dates and times are shown in.
    |
    */

    'display_date_time_format' => env('COMPASS_DISPLAY_DATE_TIME_FORMAT', 'Y-m-d H:i:s'),

    /*
    |--------------------------------------------------------------------------
    | Items per page
    |--------------------------------------------------------------------------
    |
    | The number of items a paginated list shows per page.
    |
    */

    'items_per_page' => (int) Assert::integerish(env('COMPASS_ITEMS_PER_PAGE', 15)),

    /*
    |--------------------------------------------------------------------------
    | Issue type order
    |--------------------------------------------------------------------------
    |
    | The issue types the issue lists show first, in this order, such as
    | [IssueType::BUG, IssueType::FEATURE]. Every other issue follows,
    | typed or not. Within each, the oldest opened issue comes first.
    |
    */

    'issue_type_order' => [],

    /*
    |--------------------------------------------------------------------------
    | Dashboard packages
    |--------------------------------------------------------------------------
    |
    | The packages whose locked versions the dashboard shows, each version
    | with the number of projects locking it.
    |
    */

    'dashboard_packages' => [],

    /*
    |--------------------------------------------------------------------------
    | Dependabot
    |--------------------------------------------------------------------------
    |
    | The Laravel validation rules every entry of a dependabot.yml must pass,
    | per package ecosystem ("composer", "npm"), keyed in dot notation like
    | a form request, such as ['allow.*.dependency-type' => 'not_in:all'].
    | Only the entries that cover the default branch are checked, and an
    | ecosystem left out is not checked at all. Rules are written as
    | strings, never rule objects, so the configuration can be cached.
    |
    */

    'dependabot' => [],

    /*
    |--------------------------------------------------------------------------
    | Site behind
    |--------------------------------------------------------------------------
    |
    | The minutes a site may stay behind its repository's latest commit
    | before "Site behind" is raised. Every new commit restarts them, so
    | merging a series of pull requests raises it once the merging stops.
    |
    */

    'behind_grace_minutes' => (int) Assert::integerish(env('COMPASS_BEHIND_GRACE_MINUTES', 60)),

    /*
    |--------------------------------------------------------------------------
    | Endpoint down
    |--------------------------------------------------------------------------
    |
    | The number of failed checks in a row before "Endpoint down" is raised,
    | and the minutes after a failed check below that number before the
    | endpoint is checked again. A 503 during maintenance mode is not a
    | failure, and the failures in a row start again after it.
    |
    */

    'endpoint_down_checks' => (int) Assert::integerish(env('COMPASS_ENDPOINT_DOWN_CHECKS', 2)),

    'endpoint_recheck_minutes' => (int) Assert::integerish(env('COMPASS_ENDPOINT_RECHECK_MINUTES', 1)),

    /*
    |--------------------------------------------------------------------------
    | Job locks
    |--------------------------------------------------------------------------
    |
    | A collector or task job waits while another job writes the same rows.
    | It tries again after the retry seconds, and the lock of a job whose
    | worker died is freed after the expiry minutes.
    |
    */

    'lock_retry_seconds' => (int) Assert::integerish(env('COMPASS_LOCK_RETRY_SECONDS', 60)),

    'lock_expiry_minutes' => (int) Assert::integerish(env('COMPASS_LOCK_EXPIRY_MINUTES', 15)),

    /*
    |--------------------------------------------------------------------------
    | Inspection requests
    |--------------------------------------------------------------------------
    |
    | The number of requests a minute the sites may send from one IP address
    | to ask to be inspected again. Several sites on one server share its
    | IP address, so this stays well above what one server sends at once.
    |
    */

    'inspection_requests_per_minute' => (int) Assert::integerish(env('COMPASS_INSPECTION_REQUESTS_PER_MINUTE', 60)),

    /*
    |--------------------------------------------------------------------------
    | History
    |--------------------------------------------------------------------------
    |
    | The number of days historic data is kept. Once a day, the endpoint
    | checks and the runs created, and the alerts marked done, longer ago
    | than this are removed.
    |
    */

    'history_days' => (int) Assert::integerish(env('COMPASS_HISTORY_DAYS', 30)),

    /*
    |--------------------------------------------------------------------------
    | Slack
    |--------------------------------------------------------------------------
    |
    | The incoming webhook URL of a Slack app, which posts to the channel it
    | was created for, and the alert level from which alerts are posted:
    | critical, warning or notice. An alert that opens at or above that
    | level is posted on top of the mail people subscribe to.
    | Null for either keeps Slack off.
    |
    */

    'slack' => [
        'webhook_url' => env('COMPASS_SLACK_WEBHOOK_URL'),
        'alert_level' => env('COMPASS_SLACK_ALERT_LEVEL', 'critical'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Signing in
    |--------------------------------------------------------------------------
    |
    | Credentials of the GitHub OAuth App people sign in with, and the
    | organisation whose active members may sign in. A sign-in is remembered
    | for the remember minutes after the last visit, so people who keep using
    | Compass stay signed in. Membership is checked at sign-in and again on
    | the membership check's schedule, which signs out anyone who is no
    | longer an active member.
    |
    */

    'authentication' => [
        'remember_minutes' => (int) Assert::integerish(env('COMPASS_REMEMBER_MINUTES', 1440)),
        'membership_check' => [
            'schedule' => ScheduleFrequency::DAILY,
        ],
        'github' => [
            'client_id' => env('GITHUB_CLIENT_ID'),
            'client_secret' => env('GITHUB_CLIENT_SECRET'),
            'organisation' => env('COMPASS_GITHUB_ORGANISATION'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Client
    |--------------------------------------------------------------------------
    |
    | How Compass asks the sites for their report through the Compass client.
    | The default path is where on a site the client answers, unless the
    | site's client settings name its own. The schedule is how often every
    | site is asked. A scheduler that last ran longer ago than the scheduler
    | grace minutes, at the moment of a report, counts as not running.
    |
    */

    'client' => [
        'default_path' => '/_compass',
        'schedule' => ScheduleFrequency::HOURLY,
        'scheduler_grace_minutes' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sources
    |--------------------------------------------------------------------------
    |
    | The sources Compass collects from, by name: each names its driver and
    | the settings that driver needs, and under "schedule" how often the
    | scheduler runs each collector. A collector left out is not
    | scheduled, but still runs when started by hand.
    |
    */

    'sources' => [],

];
