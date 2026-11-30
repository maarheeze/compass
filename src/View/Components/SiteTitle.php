<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Analyser\Deployment\DeploymentState;
use Maarheeze\Compass\Analyser\Deployment\DeploymentStateClassifier;
use Maarheeze\Compass\Models\Site;

class SiteTitle extends Component
{
    public readonly DeploymentState $deploymentState;

    public function __construct(
        public readonly Site $site,
        DeploymentStateClassifier $deploymentStateClassifier,
        private readonly ViewFactory $view,
    ) {
        $this->deploymentState = $deploymentStateClassifier->classify($site);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.site-title');
    }
}
