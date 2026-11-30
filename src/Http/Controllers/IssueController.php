<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Http\IssueFilter;
use Maarheeze\Compass\Http\IssueTypeOrder;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\Requests\AssigneeFilterRequest;
use Maarheeze\Compass\Http\Requests\IssueTypeFilterRequest;
use Maarheeze\Compass\Models\Issue;

readonly class IssueController
{
    public function __construct(
        private IssueTypeOrder $issueTypeOrder,
        private ItemsPerPage $itemsPerPage,
        private Translator $translator,
        private ViewFactory $view,
    ) {
    }

    public function index(
        AssigneeFilterRequest $assigneeFilterRequest,
        IssueTypeFilterRequest $issueTypeFilterRequest,
    ): View {
        $issueFilter = new IssueFilter($assigneeFilterRequest->assigneeFilter(), $issueTypeFilterRequest->issueTypeFilter());

        return $this->view->make('compass::issues.index', [
            'assigneesFilter' => $issueFilter->assigneesFilter(Issue::query(), $this->issueTypeOrder, $this->translator),
            'issueTypesFilter' => $issueFilter->issueTypesFilter(Issue::query(), $this->issueTypeOrder, $this->translator),
            'issues' => $issueFilter
                ->issues(Issue::query())
                ->listedPage($this->itemsPerPage, $this->issueTypeOrder),
        ]);
    }
}
