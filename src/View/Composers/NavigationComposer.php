<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Authentication\AuthenticatedUser;
use Maarheeze\Compass\Broadcasting\CompassChannel;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Queue\FailedJobs;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

readonly class NavigationComposer
{
    public function __construct(
        private AlertTypes $alertTypes,
        private AuthenticatedUser $authenticatedUser,
        private FailedJobs $failedJobs,
        private Request $request,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $alertsNotDone = Assert::isInstanceOf(Alert::query()->notDone()->get(), AlertCollection::class);

        $view->with([
            'alertLevelCounts' => $alertsNotDone
                ->unmutedOpen()
                ->levelCounts($this->alertTypes),
            'channelName' => CompassChannel::NAME,
            'dashboardUrl' => $this->urlGenerator->route(RouteName::DASHBOARD->value),
            'dataTabs' => $this->dataNavigationTabs(),
            'hasAlerts' => $alertsNotDone->isNotEmpty(),
            'logoutUrl' => $this->urlGenerator->route(RouteName::LOGOUT->value),
            'operationTabs' => $this->operationNavigationTabs(),
            'settingsUrl' => $this->urlGenerator->route(RouteName::SETTINGS_EDIT->value),
            'user' => $this->authenticatedUser->user(),
        ]);
    }

    private function dataNavigationTabs(): NavigationTabCollection
    {
        return new NavigationTabCollection([
            new NavigationTab(
                $this->urlGenerator->route(RouteName::DASHBOARD->value),
                Assert::string($this->translator->get('compass::navigation.dashboard')),
                'compass::icons.home',
                $this->request->routeIs(RouteName::DASHBOARD->value),
                null,
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::REPOSITORIES->value),
                Assert::string($this->translator->get('compass::navigation.repositories')),
                'compass::icons.repo',
                $this->request->routeIs(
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
                $this->urlGenerator->route(RouteName::ISSUES->value),
                Assert::string($this->translator->get('compass::navigation.issues')),
                'compass::icons.issue-opened',
                $this->request->routeIs(RouteName::ISSUES->value),
                Issue::query()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::PULL_REQUESTS->value),
                Assert::string($this->translator->get('compass::navigation.pull_requests')),
                'compass::icons.git-pull-request',
                $this->request->routeIs(RouteName::PULL_REQUESTS->value),
                PullRequest::query()->count(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::SITES->value),
                Assert::string($this->translator->get('compass::navigation.sites')),
                'compass::icons.globe',
                $this->request->routeIs(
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
                $this->urlGenerator->route(RouteName::SERVERS->value),
                Assert::string($this->translator->get('compass::navigation.servers')),
                'compass::icons.server',
                $this->request->routeIs(RouteName::SERVERS->value, RouteName::SERVER->value),
                Server::query()->count(),
            ),
        ]);
    }

    private function failedJobCount(): ?int
    {
        if (!$this->failedJobs->isCountable()) {
            return null;
        }

        $failedJobCount = $this->failedJobs->count();

        return $failedJobCount > 0 ? $failedJobCount : null;
    }

    private function operationNavigationTabs(): NavigationTabCollection
    {
        return new NavigationTabCollection([
            new NavigationTab(
                $this->urlGenerator->route(RouteName::FAILED_JOBS->value),
                Assert::string($this->translator->get('compass::navigation.failed_jobs')),
                'compass::icons.alert',
                $this->request->routeIs(RouteName::FAILED_JOBS->value),
                $this->failedJobCount(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::RUNS->value),
                Assert::string($this->translator->get('compass::navigation.runs')),
                'compass::icons.history',
                $this->request->routeIs(RouteName::RUNS->value),
                null,
            ),
        ]);
    }
}
