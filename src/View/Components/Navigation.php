<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Authentication\AuthenticatedUser;
use Maarheeze\Compass\Broadcasting\CompassChannel;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Collections\AlertLevelCountCollection;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Queue\FailedJobs;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

class Navigation extends Component
{
    public readonly AlertLevelCountCollection $alertLevelCounts;
    public readonly string $channelName;
    public readonly string $dashboardUrl;
    public readonly NavigationTabCollection $dataTabs;
    public readonly bool $hasAlerts;
    public readonly string $logoutUrl;
    public readonly NavigationTabCollection $operationTabs;
    public readonly string $settingsUrl;
    public readonly User $user;

    public function __construct(
        AlertTypes $alertTypes,
        AuthenticatedUser $authenticatedUser,
        FailedJobs $failedJobs,
        Request $request,
        Translator $translator,
        UrlGenerator $urlGenerator,
        private readonly ViewFactory $view,
    ) {
        $alertsNotDone = Assert::isInstanceOf(Alert::query()->notDone()->get(), AlertCollection::class);
        $this->alertLevelCounts = $alertsNotDone
            ->unmutedOpen()
            ->levelCounts($alertTypes);
        $this->channelName = CompassChannel::NAME;
        $this->dashboardUrl = $urlGenerator->route(RouteName::DASHBOARD->value);
        $this->dataTabs = $this->dataNavigationTabs($request, $translator, $urlGenerator);
        $this->hasAlerts = $alertsNotDone->isNotEmpty();
        $this->logoutUrl = $urlGenerator->route(RouteName::LOGOUT->value);
        $this->operationTabs = $this->operationNavigationTabs($failedJobs, $request, $translator, $urlGenerator);
        $this->settingsUrl = $urlGenerator->route(RouteName::SETTINGS_EDIT->value);
        $this->user = $authenticatedUser->user();
    }

    public function render(): View
    {
        return $this->view->make('compass::components.navigation');
    }

    private function dataNavigationTabs(
        Request $request,
        Translator $translator,
        UrlGenerator $urlGenerator,
    ): NavigationTabCollection {
        return new NavigationTabCollection([
            new NavigationTab(
                $urlGenerator->route(RouteName::DASHBOARD->value),
                Assert::string($translator->get('compass::navigation.dashboard')),
                'compass::icons.home',
                $request->routeIs(RouteName::DASHBOARD->value),
                null,
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::REPOSITORIES->value),
                Assert::string($translator->get('compass::navigation.repositories')),
                'compass::icons.repo',
                $request->routeIs(
                    RouteName::REPOSITORIES->value,
                    RouteName::REPOSITORY->value,
                    RouteName::REPOSITORY_FILE->value,
                    RouteName::REPOSITORY_FILES->value,
                    RouteName::REPOSITORY_ISSUES->value,
                    RouteName::REPOSITORY_PULL_REQUESTS->value,
                    RouteName::REPOSITORY_SITES->value,
                    RouteName::COMPOSER_PACKAGE->value,
                    RouteName::NPM_PACKAGE->value,
                ),
                Repository::query()->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::ISSUES->value),
                Assert::string($translator->get('compass::navigation.issues')),
                'compass::icons.issue-opened',
                $request->routeIs(RouteName::ISSUES->value),
                Issue::query()->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::PULL_REQUESTS->value),
                Assert::string($translator->get('compass::navigation.pull_requests')),
                'compass::icons.git-pull-request',
                $request->routeIs(RouteName::PULL_REQUESTS->value),
                PullRequest::query()->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::SITES->value),
                Assert::string($translator->get('compass::navigation.sites')),
                'compass::icons.globe',
                $request->routeIs(
                    RouteName::SITES->value,
                    RouteName::SITE->value,
                    RouteName::SITE_ENDPOINTS->value,
                    RouteName::SITE_ENDPOINT_CHECKS->value,
                    RouteName::SITE_SCHEDULED_TASKS->value,
                    RouteName::SITE_CLIENT_SETTINGS_EDIT->value,
                ),
                Site::query()->count(),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::SERVERS->value),
                Assert::string($translator->get('compass::navigation.servers')),
                'compass::icons.server',
                $request->routeIs(RouteName::SERVERS->value, RouteName::SERVER->value),
                Server::query()->count(),
            ),
        ]);
    }

    private function failedJobCount(FailedJobs $failedJobs): ?int
    {
        if (!$failedJobs->isCountable()) {
            return null;
        }

        $failedJobCount = $failedJobs->count();

        return $failedJobCount > 0 ? $failedJobCount : null;
    }

    private function operationNavigationTabs(
        FailedJobs $failedJobs,
        Request $request,
        Translator $translator,
        UrlGenerator $urlGenerator,
    ): NavigationTabCollection {
        return new NavigationTabCollection([
            new NavigationTab(
                $urlGenerator->route(RouteName::FAILED_JOBS->value),
                Assert::string($translator->get('compass::navigation.failed_jobs')),
                'compass::icons.alert',
                $request->routeIs(RouteName::FAILED_JOBS->value),
                $this->failedJobCount($failedJobs),
            ),
            new NavigationTab(
                $urlGenerator->route(RouteName::RUNS->value),
                Assert::string($translator->get('compass::navigation.runs')),
                'compass::icons.history',
                $request->routeIs(RouteName::RUNS->value),
                null,
            ),
        ]);
    }
}
