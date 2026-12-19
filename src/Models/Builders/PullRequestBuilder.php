<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Collections\PullRequestCollection;
use Maarheeze\Compass\Http\Assignee;
use Maarheeze\Compass\Http\AssigneeFilter;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\LinkedRepositoryFilter;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\PullRequestAssignee;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\FilterOption;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

/**
 * @extends Builder<PullRequest>
 */
class PullRequestBuilder extends Builder
{
    public function assignedTo(Assignee $assignee): self
    {
        return $this
            ->ofSource($assignee->source)
            ->whereHas('assignees', static function (PullRequestAssigneeBuilder $pullRequestAssignees) use ($assignee): void {
                $pullRequestAssignees->where('login', $assignee->login);
            });
    }

    public function assigneeFilterOptions(Translator $translator): FilterOptionCollection
    {
        $unassignedPullRequestCount = $this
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
                $unassignedPullRequestCount,
                AssigneeFilter::unassignedRouteParameters(),
                null,
            ));
    }

    public function latestOpened(): self
    {
        return $this->latest('opened_at');
    }

    public function listed(): PullRequestCollection
    {
        return Assert::isInstanceOf($this->inListedOrder()->get(), PullRequestCollection::class);
    }

    /**
     * @return LengthAwarePaginator<int, PullRequest>
     */
    public function listedPage(ItemsPerPage $itemsPerPage): LengthAwarePaginator
    {
        return $this
            ->inListedOrder()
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

    public function ofRepository(Repository $repository): self
    {
        return $this->where('repository_id', $repository->getKey());
    }

    public function ofSource(string $source): self
    {
        return $this->where('source', $source);
    }

    public function repositoryFilterOptions(Translator $translator): FilterOptionCollection
    {
        $repositoryFilterOptions = $this->repositoryFilterOptionsOfRepositoriesWithPullRequests();
        $pullRequestCountWithoutRepository = $this
            ->clone()
            ->withoutRepository()
            ->count();

        if ($pullRequestCountWithoutRepository === 0) {
            return $repositoryFilterOptions;
        }

        return $repositoryFilterOptions->prepend(new FilterOption(
            Assert::string($translator->get('compass::repository.without_repository')),
            $pullRequestCountWithoutRepository,
            LinkedRepositoryFilter::withoutRepositoryRouteParameters(),
            null,
        ));
    }

    public function unassigned(): self
    {
        return $this->whereDoesntHave('assignees');
    }

    public function withoutRepository(): self
    {
        return $this->whereNull('repository_id');
    }

    private function assigneeFilterOptionsOfSource(string $source): FilterOptionCollection
    {
        $pullRequestAssigneesOfSource = PullRequestAssignee::query()
            ->ofPullRequestsMatching($this->clone()->ofSource($source))
            ->distinct()
            ->get(['login', 'avatar_url']);
        $assigneeFilterOptions = new FilterOptionCollection();

        foreach ($pullRequestAssigneesOfSource as $pullRequestAssignee) {
            $assignee = new Assignee($source, $pullRequestAssignee->login);
            $pullRequestCountOfAssignee = $this
                ->clone()
                ->assignedTo($assignee)
                ->count();
            $assigneeFilterOptions->push(new FilterOption(
                $pullRequestAssignee->login,
                $pullRequestCountOfAssignee,
                $assignee->routeParameters(),
                $pullRequestAssignee->avatar_url,
            ));
        }

        return $assigneeFilterOptions;
    }

    private function inListedOrder(): self
    {
        return $this
            ->with(['assignees', 'repository'])
            ->latestOpened();
    }

    private function repositoryFilterOptionsOfRepositoriesWithPullRequests(): FilterOptionCollection
    {
        $matchingPullRequests = $this;
        $pullRequestsOfRepository = static function (self $repositoryPullRequests) use ($matchingPullRequests): void {
            $repositoryPullRequests->mergeConstraintsFrom($matchingPullRequests);
        };
        $repositoriesWithPullRequests = Repository::query()
            ->whereHas('pullRequests', $pullRequestsOfRepository)
            ->withCount(['pullRequests' => $pullRequestsOfRepository])
            ->get();
        $repositoryFilterOptions = new FilterOptionCollection();

        foreach ($repositoriesWithPullRequests as $repositoryWithPullRequests) {
            $repositoryFilterOptions->push(new FilterOption(
                $repositoryWithPullRequests->name,
                $repositoryWithPullRequests->pull_requests_count,
                LinkedRepositoryFilter::repositoryRouteParameters($repositoryWithPullRequests),
                null,
            ));
        }

        return $repositoryFilterOptions->sortedByLabel();
    }
}
