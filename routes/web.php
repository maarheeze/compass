<?php

declare(strict_types=1);

use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Maarheeze\Compass\Http\Controllers\AlertController;
use Maarheeze\Compass\Http\Controllers\ClientController;
use Maarheeze\Compass\Http\Controllers\ComposerPackageController;
use Maarheeze\Compass\Http\Controllers\ComposerPackageVersionController;
use Maarheeze\Compass\Http\Controllers\DashboardController;
use Maarheeze\Compass\Http\Controllers\FailedJobController;
use Maarheeze\Compass\Http\Controllers\GitHubController;
use Maarheeze\Compass\Http\Controllers\IssueController;
use Maarheeze\Compass\Http\Controllers\NavigationController;
use Maarheeze\Compass\Http\Controllers\NpmPackageController;
use Maarheeze\Compass\Http\Controllers\NpmPackageVersionController;
use Maarheeze\Compass\Http\Controllers\PullRequestController;
use Maarheeze\Compass\Http\Controllers\RepositoryController;
use Maarheeze\Compass\Http\Controllers\RunController;
use Maarheeze\Compass\Http\Controllers\ServerController;
use Maarheeze\Compass\Http\Controllers\SettingsController;
use Maarheeze\Compass\Http\Controllers\SiteClientSettingsController;
use Maarheeze\Compass\Http\Controllers\SiteController;
use Maarheeze\Compass\Http\Controllers\SiteEndpointCheckController;
use Maarheeze\Compass\Http\Middleware\Authenticate;
use Maarheeze\Compass\Http\Middleware\RedirectIfAuthenticated;
use Maarheeze\Compass\Http\Middleware\RenewRememberCookie;
use Maarheeze\Compass\Http\RouteName;

Route::middleware('web')
    ->prefix(config('compass.path'))
    ->group(static function (): void {
        Route::middleware(RedirectIfAuthenticated::class)->group(static function (): void {
            Route::view('/login', 'compass::auth.login')->name(RouteName::LOGIN);

            Route::get('/auth/github', [GitHubController::class, 'redirect'])->name(RouteName::GITHUB_REDIRECT);
            Route::get('/auth/github/callback', [GitHubController::class, 'callback'])->name(RouteName::GITHUB_CALLBACK);
        });

        Route::middleware([Authenticate::class, RenewRememberCookie::class])->group(static function (): void {
            Route::get('/', [DashboardController::class, 'show'])->name(RouteName::DASHBOARD);

            Route::prefix('/live')->group(static function (): void {
                Route::get('/alerts', [DashboardController::class, 'alerts'])->name(RouteName::LIVE_DASHBOARD_ALERTS);
                Route::get('/alerts/recent', [AlertController::class, 'recent'])->name(RouteName::LIVE_RECENT_ALERTS);
                Route::get('/alerts/{alert}/details', [AlertController::class, 'details'])->name(RouteName::LIVE_ALERT_DETAILS);
                Route::get('/alerts/{alert}/history', [AlertController::class, 'history'])->name(RouteName::LIVE_ALERT_HISTORY);
                Route::get('/alerts/{alert}/row', [AlertController::class, 'row'])->name(RouteName::LIVE_ALERT_ROW);
                Route::get('/failed-jobs', [FailedJobController::class, 'failedJobs'])->name(RouteName::LIVE_FAILED_JOBS);
                Route::get('/navigation/alert-button', [NavigationController::class, 'alertButton'])->name(RouteName::LIVE_NAVIGATION_ALERT_BUTTON);
                Route::get('/navigation/data-tabs', [NavigationController::class, 'dataTabs'])->name(RouteName::LIVE_NAVIGATION_DATA_TABS);
                Route::get('/navigation/operation-tabs', [NavigationController::class, 'operationTabs'])->name(RouteName::LIVE_NAVIGATION_OPERATION_TABS);
                Route::get('/repositories/{repository}/alerts', [RepositoryController::class, 'alerts'])->name(RouteName::LIVE_REPOSITORY_ALERTS);
                Route::get('/repositories/{repository}/tabs', [RepositoryController::class, 'tabs'])->name(RouteName::LIVE_REPOSITORY_TABS);
                Route::get('/runs', [RunController::class, 'history'])->name(RouteName::LIVE_RUNS);
                Route::get('/servers/{server}/alerts', [ServerController::class, 'alerts'])->name(RouteName::LIVE_SERVER_ALERTS);
                Route::get('/servers/{server}/tabs', [ServerController::class, 'tabs'])->name(RouteName::LIVE_SERVER_TABS);
                Route::get('/sites/{site}/alerts', [SiteController::class, 'alerts'])->name(RouteName::LIVE_SITE_ALERTS);
                Route::get('/sites/{site}/tabs', [SiteController::class, 'tabs'])->name(RouteName::LIVE_SITE_TABS);
                Route::get('/sites/{site}/reports', [SiteController::class, 'reports'])->name(RouteName::LIVE_SITE_REPORTS);
            });

            Route::get('/alerts', [AlertController::class, 'index'])->name(RouteName::ALERTS);
            Route::prefix('/alerts/{alert}')->group(static function (): void {
                Route::get('/', [AlertController::class, 'show'])->name(RouteName::ALERT);
                Route::post('/assign', [AlertController::class, 'assign'])->name(RouteName::ALERT_ASSIGN);
                Route::post('/mark-done', [AlertController::class, 'markDone'])->name(RouteName::ALERT_MARK_DONE);
                Route::post('/mute', [AlertController::class, 'mute'])->name(RouteName::ALERT_MUTE);
                Route::post('/reopen', [AlertController::class, 'reopen'])->name(RouteName::ALERT_REOPEN);
                Route::post('/unassign', [AlertController::class, 'unassign'])->name(RouteName::ALERT_UNASSIGN);
                Route::post('/unmute', [AlertController::class, 'unmute'])->name(RouteName::ALERT_UNMUTE);
            });

            Route::get('/repositories', [RepositoryController::class, 'index'])->name(RouteName::REPOSITORIES);
            Route::get('/repositories/{repository}', [RepositoryController::class, 'show'])->name(RouteName::REPOSITORY);
            Route::delete('/repositories/{repository}', [RepositoryController::class, 'delete'])->name(RouteName::REPOSITORY_DELETE);
            Route::post('/repositories/{repository}/ignore', [RepositoryController::class, 'ignore'])->name(RouteName::REPOSITORY_IGNORE);
            Route::get('/repositories/{repository}/files', [RepositoryController::class, 'files'])->name(RouteName::REPOSITORY_FILES);
            Route::get('/repositories/{repository}/files/{repositoryFile}', [RepositoryController::class, 'file'])->name(RouteName::REPOSITORY_FILE);
            Route::get('/repositories/{repository}/issues', [RepositoryController::class, 'issues'])->name(RouteName::REPOSITORY_ISSUES);
            Route::get('/repositories/{repository}/pull-requests', [RepositoryController::class, 'pullRequests'])->name(RouteName::REPOSITORY_PULL_REQUESTS);
            Route::get('/repositories/{repository}/security-alerts', [RepositoryController::class, 'securityAlerts'])->name(RouteName::REPOSITORY_SECURITY_ALERTS);
            Route::get('/repositories/{repository}/sites', [RepositoryController::class, 'sites'])->name(RouteName::REPOSITORY_SITES);
            Route::get('/issues', [IssueController::class, 'index'])->name(RouteName::ISSUES);
            Route::get('/pull-requests', [PullRequestController::class, 'index'])->name(RouteName::PULL_REQUESTS);
            Route::get('/packages/composer/{packageName}/versions/{version}', [ComposerPackageVersionController::class, 'show'])
                ->where(['packageName' => '.+', 'version' => '.+'])
                ->name(RouteName::COMPOSER_PACKAGE_VERSION);
            Route::get('/packages/composer/{packageName}', [ComposerPackageController::class, 'show'])
                ->where('packageName', '.+')
                ->name(RouteName::COMPOSER_PACKAGE);
            Route::get('/packages/npm/{packageName}/versions/{version}', [NpmPackageVersionController::class, 'show'])
                ->where(['packageName' => '.+', 'version' => '.+'])
                ->name(RouteName::NPM_PACKAGE_VERSION);
            Route::get('/packages/npm/{packageName}', [NpmPackageController::class, 'show'])
                ->where('packageName', '.+')
                ->name(RouteName::NPM_PACKAGE);

            Route::get('/servers', [ServerController::class, 'index'])->name(RouteName::SERVERS);
            Route::get('/servers/{server}', [ServerController::class, 'show'])->name(RouteName::SERVER);
            Route::get('/servers/{server}/sites', [ServerController::class, 'sites'])->name(RouteName::SERVER_SITES);

            Route::prefix('/sites')->group(static function (): void {
                Route::get('/', [SiteController::class, 'index'])->name(RouteName::SITES);
                Route::get('/{site}', [SiteController::class, 'show'])->name(RouteName::SITE);
                Route::delete('/{site}', [SiteController::class, 'delete'])->name(RouteName::SITE_DELETE);
                Route::post('/{site}/ignore', [SiteController::class, 'ignore'])->name(RouteName::SITE_IGNORE);
                Route::post('/{site}/inspect', [SiteController::class, 'inspect'])->name(RouteName::SITE_INSPECT);
                Route::get('/{site}/endpoints', [SiteController::class, 'endpoints'])->name(RouteName::SITE_ENDPOINTS);
                Route::get('/{site}/scheduled-tasks', [SiteController::class, 'scheduledTasks'])->name(RouteName::SITE_SCHEDULED_TASKS);
                Route::get('/{site}/endpoint-checks/{endpointPath}', [SiteEndpointCheckController::class, 'index'])
                    ->name(RouteName::SITE_ENDPOINT_CHECKS);
                Route::delete('/{site}/endpoint-checks/{endpointPath}', [SiteEndpointCheckController::class, 'delete'])
                    ->name(RouteName::SITE_ENDPOINT_CHECKS_DELETE);
                Route::get('/{site}/client-settings/edit', [SiteClientSettingsController::class, 'edit'])
                    ->name(RouteName::SITE_CLIENT_SETTINGS_EDIT);
                Route::patch('/{site}/client-settings', [SiteClientSettingsController::class, 'update'])
                    ->name(RouteName::SITE_CLIENT_SETTINGS_UPDATE);
            });

            Route::get('/runs', [RunController::class, 'index'])->name(RouteName::RUNS);
            Route::post('/runs', [RunController::class, 'run'])->name(RouteName::RUNS_RUN);

            Route::get('/failed-jobs', [FailedJobController::class, 'index'])->name(RouteName::FAILED_JOBS);
            Route::delete('/failed-jobs/{failedJob}', [FailedJobController::class, 'delete'])->name(RouteName::FAILED_JOB_DELETE);
            Route::post('/failed-jobs/{failedJob}/retry', [FailedJobController::class, 'retry'])->name(RouteName::FAILED_JOB_RETRY);

            Route::get('/settings', [SettingsController::class, 'edit'])->name(RouteName::SETTINGS_EDIT);
            Route::patch('/settings', [SettingsController::class, 'update'])->name(RouteName::SETTINGS_UPDATE);

            Route::post('/logout', [GitHubController::class, 'logout'])->name(RouteName::LOGOUT);
        });
    });

Route::prefix(config('compass.path'))
    ->middleware(ThrottleRequests::using(RouteName::API_CLIENT))
    ->group(static function (): void {
        Route::post('/api/client', [ClientController::class, 'store'])->name(RouteName::API_CLIENT);
    });
