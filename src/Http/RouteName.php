<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

enum RouteName: string
{
    case ALERT = 'compass.alert';
    case ALERTS = 'compass.alerts';
    case ALERT_ASSIGN = 'compass.alert.assign';
    case ALERT_MARK_DONE = 'compass.alert.mark-done';
    case ALERT_MUTE = 'compass.alert.mute';
    case ALERT_REOPEN = 'compass.alert.reopen';
    case ALERT_UNASSIGN = 'compass.alert.unassign';
    case ALERT_UNMUTE = 'compass.alert.unmute';
    case API_CLIENT = 'compass.api.client';
    case COMPOSER_PACKAGE = 'compass.composer-package';
    case COMPOSER_PACKAGE_VERSION = 'compass.composer-package.version';
    case DASHBOARD = 'compass.dashboard';
    case FAILED_JOBS = 'compass.failed-jobs';
    case FAILED_JOB_DELETE = 'compass.failed-job.delete';
    case FAILED_JOB_RETRY = 'compass.failed-job.retry';
    case GITHUB_CALLBACK = 'compass.auth.github.callback';
    case GITHUB_REDIRECT = 'compass.auth.github';
    case ISSUES = 'compass.issues';
    case LIVE_ALERT_DETAILS = 'compass.live.alert.details';
    case LIVE_ALERT_HISTORY = 'compass.live.alert.history';
    case LIVE_ALERT_ROW = 'compass.live.alert.row';
    case LIVE_DASHBOARD_ALERTS = 'compass.live.dashboard.alerts';
    case LIVE_FAILED_JOBS = 'compass.live.failed-jobs';
    case LIVE_NAVIGATION_ALERT_BUTTON = 'compass.live.navigation.alert-button';
    case LIVE_NAVIGATION_DATA_TABS = 'compass.live.navigation.data-tabs';
    case LIVE_NAVIGATION_OPERATION_TABS = 'compass.live.navigation.operation-tabs';
    case LIVE_RECENT_ALERTS = 'compass.live.recent-alerts';
    case LIVE_REPOSITORY_ALERTS = 'compass.live.repository.alerts';
    case LIVE_REPOSITORY_TABS = 'compass.live.repository.tabs';
    case LIVE_RUNS = 'compass.live.runs';
    case LIVE_SERVER_ALERTS = 'compass.live.server.alerts';
    case LIVE_SERVER_TABS = 'compass.live.server.tabs';
    case LIVE_SITE_ALERTS = 'compass.live.site.alerts';
    case LIVE_SITE_REPORTS = 'compass.live.site.reports';
    case LIVE_SITE_TABS = 'compass.live.site.tabs';
    case LOGIN = 'compass.login';
    case LOGOUT = 'compass.logout';
    case NPM_PACKAGE = 'compass.npm-package';
    case NPM_PACKAGE_VERSION = 'compass.npm-package.version';
    case PULL_REQUESTS = 'compass.pull-requests';
    case REPOSITORIES = 'compass.repositories';
    case REPOSITORY = 'compass.repository';
    case REPOSITORY_DELETE = 'compass.repository.delete';
    case REPOSITORY_FILE = 'compass.repository.file';
    case REPOSITORY_FILES = 'compass.repository.files';
    case REPOSITORY_IGNORE = 'compass.repository.ignore';
    case REPOSITORY_ISSUES = 'compass.repository.issues';
    case REPOSITORY_PULL_REQUESTS = 'compass.repository.pull-requests';
    case REPOSITORY_SECURITY_ALERTS = 'compass.repository.security-alerts';
    case REPOSITORY_SITES = 'compass.repository.sites';
    case RUNS = 'compass.runs';
    case RUNS_RUN = 'compass.runs.run';
    case SERVER = 'compass.server';
    case SERVERS = 'compass.servers';
    case SERVER_SITES = 'compass.server.sites';
    case SETTINGS_EDIT = 'compass.settings.edit';
    case SETTINGS_UPDATE = 'compass.settings.update';
    case SITE = 'compass.site';
    case SITES = 'compass.sites';
    case SITE_CLIENT_SETTINGS_EDIT = 'compass.site.client-settings.edit';
    case SITE_CLIENT_SETTINGS_UPDATE = 'compass.site.client-settings.update';
    case SITE_DELETE = 'compass.site.delete';
    case SITE_ENDPOINT_CHECKS = 'compass.site.endpoint-checks';
    case SITE_ENDPOINT_CHECKS_DELETE = 'compass.site.endpoint-checks.delete';
    case SITE_ENDPOINTS = 'compass.site.endpoints';
    case SITE_IGNORE = 'compass.site.ignore';
    case SITE_INSPECT = 'compass.site.inspect';
    case SITE_SCHEDULED_TASKS = 'compass.site.scheduled-tasks';
}
