<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Http\Requests\OperationNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Queue\FailedJobs;
use Maarheeze\Compass\View\NavigationTab;
use Maarheeze\Compass\View\OperationNavigationTab;
use Webmozart\Assert\Assert;

readonly class NavigationOperationTabsComposer
{
    public function __construct(
        private FailedJobs $failedJobs,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function compose(View $view): void
    {
        $activeOperationNavigationTab = Assert::nullOrIsInstanceOf($view->getData()['activeOperationNavigationTab'], OperationNavigationTab::class);

        $view->with([
            'liveUrl' => $this->liveUrl($activeOperationNavigationTab),
            'tabs' => $this->tabs($activeOperationNavigationTab),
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

    private function liveUrl(?OperationNavigationTab $activeOperationNavigationTab): string
    {
        if ($activeOperationNavigationTab === null) {
            return $this->urlGenerator->route(RouteName::LIVE_NAVIGATION_OPERATION_TABS->value);
        }

        return $this->urlGenerator->route(RouteName::LIVE_NAVIGATION_OPERATION_TABS->value, [
            OperationNavigationTabsRequest::ACTIVE_PARAMETER => $activeOperationNavigationTab->value,
        ]);
    }

    private function tabs(?OperationNavigationTab $activeOperationNavigationTab): NavigationTabCollection
    {
        return new NavigationTabCollection([
            new NavigationTab(
                $this->urlGenerator->route(RouteName::FAILED_JOBS->value),
                Assert::string($this->translator->get('compass::navigation.failed_jobs')),
                'compass::icons.alert',
                $activeOperationNavigationTab === OperationNavigationTab::FAILED_JOBS,
                $this->failedJobCount(),
            ),
            new NavigationTab(
                $this->urlGenerator->route(RouteName::RUNS->value),
                Assert::string($this->translator->get('compass::navigation.runs')),
                'compass::icons.history',
                $activeOperationNavigationTab === OperationNavigationTab::RUNS,
                null,
            ),
        ]);
    }
}
