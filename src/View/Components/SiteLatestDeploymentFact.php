<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Site;

class SiteLatestDeploymentFact extends Component
{
    public readonly ?Deployment $latestDeployment;
    public readonly ?string $undeployedCommitsUrl;

    public function __construct(
        Site $site,
        private readonly ViewFactory $view,
    ) {
        $this->latestDeployment = $site->latestDeployment;
        $this->undeployedCommitsUrl = $this->undeployedCommitsUrl($site);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.site-latest-deployment-fact');
    }

    public function shouldRender(): bool
    {
        return $this->latestDeployment !== null;
    }

    private function undeployedCommitsUrl(Site $site): ?string
    {
        $repository = $site->repository;
        $commitHash = $site->latestDeployment?->commit_hash;

        if ($repository === null || $commitHash === null || $commitHash === $repository->last_commit_sha) {
            return null;
        }

        return $repository->compareUrl($commitHash);
    }
}
