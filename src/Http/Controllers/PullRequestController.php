<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\PullRequestFilter;
use Maarheeze\Compass\Http\Requests\AssigneeFilterRequest;
use Maarheeze\Compass\Http\Requests\LinkedRepositoryFilterRequest;
use Maarheeze\Compass\Models\PullRequest;

readonly class PullRequestController
{
    public function __construct(
        private ItemsPerPage $itemsPerPage,
        private Translator $translator,
        private ViewFactory $view,
    ) {
    }

    public function index(
        AssigneeFilterRequest $assigneeFilterRequest,
        LinkedRepositoryFilterRequest $linkedRepositoryFilterRequest,
    ): View {
        $pullRequestFilter = new PullRequestFilter(
            $assigneeFilterRequest->assigneeFilter(),
            $linkedRepositoryFilterRequest->linkedRepositoryFilter(),
        );

        return $this->view->make('compass::pull-requests.index', [
            'assigneesFilter' => $pullRequestFilter->assigneesFilter(PullRequest::query(), $this->translator),
            'pullRequests' => $pullRequestFilter
                ->pullRequests(PullRequest::query())
                ->listedPage($this->itemsPerPage),
            'repositoriesFilter' => $pullRequestFilter->repositoriesFilter(PullRequest::query(), $this->translator),
        ]);
    }
}
