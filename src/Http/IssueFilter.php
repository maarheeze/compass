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
    ) {
    }

    public function assigneesFilter(IssueBuilder $issues, IssueTypeOrder $issueTypeOrder, Translator $translator): Filter
    {
        return AssigneeFilter::assigneesFilter(
            $this->issueTypeFilter
                ->issues($issues)
                ->listed($issueTypeOrder)
                ->assigneeFilterOptions($translator),
            $translator,
        );
    }

    public function issues(IssueBuilder $issues): IssueBuilder
    {
        return $this->issueTypeFilter->issues($this->assigneeFilter->issues($issues));
    }

    public function issueTypesFilter(IssueBuilder $issues, IssueTypeOrder $issueTypeOrder, Translator $translator): Filter
    {
        return IssueTypeFilter::issueTypesFilter(
            $this->assigneeFilter
                ->issues($issues)
                ->listed($issueTypeOrder)
                ->issueTypeFilterOptions($translator),
            $translator,
        );
    }
}
