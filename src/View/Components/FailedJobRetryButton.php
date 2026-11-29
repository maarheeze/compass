<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Queue\FailedJob;

class FailedJobRetryButton extends Component
{
    public readonly string $retryUrl;

    public function __construct(
        FailedJob $failedJob,
        UrlGenerator $urlGenerator,
        private readonly ViewFactory $view,
    ) {
        $this->retryUrl = $urlGenerator->route(RouteName::FAILED_JOB_RETRY->value, $failedJob->id);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.failed-job-retry-button');
    }
}
