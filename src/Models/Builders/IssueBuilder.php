<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Collections\IssueCollection;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\Http\Assignee;
use Maarheeze\Compass\Http\AssigneeFilter;
use Maarheeze\Compass\Http\IssuePriorityFilter;
use Maarheeze\Compass\Http\IssueTypeFilter;
use Maarheeze\Compass\Http\IssueTypeOrder;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\LinkedRepositoryFilter;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\IssueAssignee;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\FilterOption;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

/**
 * @extends Builder<Issue>
 */
class IssueBuilder extends Builder
{
    public function assignedTo(Assignee $assignee): self
    {
        return $this
            ->ofSource($assignee->source)
            ->whereHas('assignees', static function (IssueAssigneeBuilder $issueAssignees) use ($assignee): void {
                $issueAssignees->where('login', $assignee->login);
            });
    }

    public function assigneeFilterOptions(Translator $translator): FilterOptionCollection
    {
        $unassignedIssueCount = $this
            ->clone()
            ->unassigned()
            ->count();
        $sources = $this
            ->clone()
            ->distinct()
            ->pluck('source');
        $assigneeFilterOptions = new FilterOptionCollection();

        foreach ($sources as $source) {
            $assigneeFilterOptions = $assigneeFilterOptions->merge($this->assigneeFilterOptionsOfSource(Assert::string($source)));
        }

        return $assigneeFilterOptions
            ->sortedByLabel()
            ->prepend(new FilterOption(
                Assert::string($translator->get('compass::assignee.unassigned')),
                $unassignedIssueCount,
                AssigneeFilter::unassignedRouteParameters(),
                null,
            ));
    }

    public function issuePriorityFilterOptions(Translator $translator): FilterOptionCollection
    {
        $unprioritisedIssueCount = $this
            ->clone()
            ->unprioritised()
            ->count();
        $issuePriorityFilterOptions = new FilterOptionCollection();

        foreach (IssuePriority::displayOrder() as $issuePriority) {
            $issueCountOfPriority = $this
                ->clone()
                ->ofIssuePriority($issuePriority)
                ->count();
            $issuePriorityFilterOptions->push(new FilterOption(
                Assert::string($translator->get($issuePriority->labelKey())),
                $issueCountOfPriority,
                IssuePriorityFilter::issuePriorityRouteParameters($issuePriority),
                null,
            ));
        }

        return $issuePriorityFilterOptions->push(new FilterOption(
            Assert::string($translator->get('compass::issue.unprioritised')),
            $unprioritisedIssueCount,
            IssuePriorityFilter::unprioritisedRouteParameters(),
            null,
        ));
    }

    public function issueTypeFilterOptions(Translator $translator): FilterOptionCollection
    {
        $untypedIssueCount = $this
            ->clone()
            ->untyped()
            ->count();
        $issueTypeFilterOptions = new FilterOptionCollection();

        foreach (IssueType::displayOrder() as $issueType) {
            $issueCountOfType = $this
                ->clone()
                ->ofIssueType($issueType)
                ->count();
            $issueTypeFilterOptions->push(new FilterOption(
                Assert::string($translator->get($issueType->labelKey())),
                $issueCountOfType,
                IssueTypeFilter::issueTypeRouteParameters($issueType),
                null,
            ));
        }

        return $issueTypeFilterOptions->push(new FilterOption(
            Assert::string($translator->get('compass::issue.untyped')),
            $untypedIssueCount,
            IssueTypeFilter::untypedRouteParameters(),
            null,
        ));
    }

    public function listed(IssueTypeOrder $issueTypeOrder): IssueCollection
    {
        return Assert::isInstanceOf($this->inListedOrder($issueTypeOrder)->get(), IssueCollection::class);
    }

    /**
     * @return LengthAwarePaginator<int, Issue>
     */
    public function listedPage(ItemsPerPage $itemsPerPage, IssueTypeOrder $issueTypeOrder): LengthAwarePaginator
    {
        return $this
            ->inListedOrder($issueTypeOrder)
            ->paginate($itemsPerPage->value)
            ->withQueryString();
    }

    public function notReturnedByRun(Uuid $runId): self
    {
        return $this->whereNot('run_id', $runId);
    }

    /**
     * @param Collection<int, string> $externalIds
     */

    public function ofExternalIds(Collection $externalIds): self
    {
        return $this->whereIn('external_id', $externalIds);
    }

    public function ofIssuePriority(IssuePriority $issuePriority): self
    {
        return $this->where('priority', $issuePriority);
    }

    public function ofIssueType(IssueType $issueType): self
    {
        return $this->where('type', $issueType);
    }

    public function ofRepository(Repository $repository): self
    {
        return $this->where('repository_id', $repository->getKey());
    }

    public function ofSource(string $source): self
    {
        return $this->where('source', $source);
    }

    public function oldestOpened(): self
    {
        return $this->oldest('opened_at');
    }

    public function repositoryFilterOptions(Translator $translator): FilterOptionCollection
    {
        $repositoryFilterOptions = $this->repositoryFilterOptionsOfRepositoriesWithIssues();
        $issueCountWithoutRepository = $this
            ->clone()
            ->withoutRepository()
            ->count();

        if ($issueCountWithoutRepository === 0) {
            return $repositoryFilterOptions;
        }

        return $repositoryFilterOptions->prepend(new FilterOption(
            Assert::string($translator->get('compass::repository.without_repository')),
            $issueCountWithoutRepository,
            LinkedRepositoryFilter::withoutRepositoryRouteParameters(),
            null,
        ));
    }

    public function unassigned(): self
    {
        return $this->whereDoesntHave('assignees');
    }

    public function unprioritised(): self
    {
        return $this->whereNull('priority');
    }

    public function untyped(): self
    {
        return $this->whereNull('type');
    }

    public function withoutRepository(): self
    {
        return $this->whereNull('repository_id');
    }

    private function assigneeFilterOptionsOfSource(string $source): FilterOptionCollection
    {
        $issueAssigneesOfSource = IssueAssignee::query()
            ->ofIssuesMatching($this->clone()->ofSource($source))
            ->distinct()
            ->get(['login', 'avatar_url']);
        $assigneeFilterOptions = new FilterOptionCollection();

        foreach ($issueAssigneesOfSource as $issueAssignee) {
            $assignee = new Assignee($source, $issueAssignee->login);
            $issueCountOfAssignee = $this
                ->clone()
                ->assignedTo($assignee)
                ->count();
            $assigneeFilterOptions->push(new FilterOption(
                $issueAssignee->login,
                $issueCountOfAssignee,
                $assignee->routeParameters(),
                $issueAssignee->avatar_url,
            ));
        }

        return $assigneeFilterOptions;
    }

    private function inListedOrder(IssueTypeOrder $issueTypeOrder): self
    {
        return $this
            ->with(['assignees', 'repository'])
            ->inOrderOf('type', $issueTypeOrder->issueTypes)
            ->oldestOpened();
    }

    private function repositoryFilterOptionsOfRepositoriesWithIssues(): FilterOptionCollection
    {
        $matchingIssues = $this;
        $issuesOfRepository = static function (self $repositoryIssues) use ($matchingIssues): void {
            $repositoryIssues->mergeConstraintsFrom($matchingIssues);
        };
        $repositoriesWithIssues = Repository::query()
            ->whereHas('issues', $issuesOfRepository)
            ->withCount(['issues' => $issuesOfRepository])
            ->get();
        $repositoryFilterOptions = new FilterOptionCollection();

        foreach ($repositoriesWithIssues as $repositoryWithIssues) {
            $repositoryFilterOptions->push(new FilterOption(
                $repositoryWithIssues->name,
                $repositoryWithIssues->issues_count,
                LinkedRepositoryFilter::repositoryRouteParameters($repositoryWithIssues),
                null,
            ));
        }

        return $repositoryFilterOptions->sortedByLabel();
    }
}
