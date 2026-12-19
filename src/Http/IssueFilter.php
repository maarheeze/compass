<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Models\Builders\IssueBuilder;
use Maarheeze\Compass\View\Filter;

readonly class IssueFilter
{
    public function __construct(
        private AssigneeFilter $assigneeFilter,
        private IssueTypeFilter $issueTypeFilter,
        private IssuePriorityFilter $issuePriorityFilter,
    ) {
    }

    public function assigneesFilter(IssueBuilder $issues, Translator $translator): Filter
    {
        return AssigneeFilter::assigneesFilter(
            $this->issuePriorityFilter
                ->issues($this->issueTypeFilter->issues($issues))
                ->assigneeFilterOptions($translator),
            $translator,
        );
    }

    public function issuePrioritiesFilter(IssueBuilder $issues, Translator $translator): Filter
    {
        return IssuePriorityFilter::issuePrioritiesFilter(
            $this->issueTypeFilter
                ->issues($this->assigneeFilter->issues($issues))
                ->issuePriorityFilterOptions($translator),
            $translator,
        );
    }

    public function issues(IssueBuilder $issues): IssueBuilder
    {
        return $this->issuePriorityFilter->issues(
            $this->issueTypeFilter->issues($this->assigneeFilter->issues($issues)),
        );
    }

    public function issueTypesFilter(IssueBuilder $issues, Translator $translator): Filter
    {
        return IssueTypeFilter::issueTypesFilter(
            $this->issuePriorityFilter
                ->issues($this->assigneeFilter->issues($issues))
                ->issueTypeFilterOptions($translator),
            $translator,
        );
    }
}
