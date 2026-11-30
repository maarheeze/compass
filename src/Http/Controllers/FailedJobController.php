<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Queue\FailedJob;
use Maarheeze\Compass\Queue\FailedJobs;

readonly class FailedJobController
{
    public function __construct(
        private FailedJobs $failedJobs,
        private ItemsPerPage $itemsPerPage,
        private Redirector $redirector,
        private ResponseFactory $responseFactory,
        private ViewFactory $view,
    ) {
    }

    public function delete(FailedJob $failedJob, Request $request): RedirectResponse|Response
    {
        $this->failedJobs->delete($failedJob);

        return $this->actionResponse($request);
    }

    public function index(): View
    {
        return $this->view->make('compass::failed-jobs.index', [
            'failedJobs' => $this->failedJobs->listed($this->itemsPerPage),
        ]);
    }

    public function retry(FailedJob $failedJob, Request $request): RedirectResponse|Response
    {
        $this->failedJobs->retry($failedJob);

        return $this->actionResponse($request);
    }

    private function actionResponse(Request $request): RedirectResponse|Response
    {
        if ($request->expectsJson()) {
            return $this->responseFactory->noContent(Response::HTTP_ACCEPTED);
        }

        return $this->redirector->route(RouteName::FAILED_JOBS);
    }
}
