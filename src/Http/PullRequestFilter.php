<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Models\Builders\PullRequestBuilder;
use Maarheeze\Compass\View\Filter;

readonly class PullRequestFilter
{
    public function __construct(
        private AssigneeFilter $assigneeFilter,
        private LinkedRepositoryFilter $linkedRepositoryFilter,
    ) {
    }

    public function assigneesFilter(PullRequestBuilder $pullRequests, Translator $translator): Filter
    {
        return AssigneeFilter::assigneesFilter(
            $this->linkedRepositoryFilter
                ->pullRequests($pullRequests)
                ->assigneeFilterOptions($translator),
            $translator,
        );
    }

    public function pullRequests(PullRequestBuilder $pullRequests): PullRequestBuilder
    {
        return $this->linkedRepositoryFilter->pullRequests($this->assigneeFilter->pullRequests($pullRequests));
    }

    public function repositoriesFilter(PullRequestBuilder $pullRequests, Translator $translator): Filter
    {
        return LinkedRepositoryFilter::repositoriesFilter(
            $this->assigneeFilter
                ->pullRequests($pullRequests)
                ->repositoryFilterOptions($translator),
            $translator,
        );
    }
}
