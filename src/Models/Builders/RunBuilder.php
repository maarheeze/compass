<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Pagination\LengthAwarePaginator;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\RunStatus;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\RunTypeFilter;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\View\FilterOption;
use Webmozart\Assert\Assert;

/**
 * @extends Builder<Run>
 */
class RunBuilder extends Builder
{
    public function createdBefore(CarbonImmutable $moment): self
    {
        return $this->where('created_at', '<', $moment);
    }

    /**
     * @return LengthAwarePaginator<int, Run>
     */
    public function listed(ItemsPerPage $itemsPerPage): LengthAwarePaginator
    {
        $this->with([
            'failures',
            'results.subject' => static function (MorphTo $subjectRelation): void {
                $subjectRelation->morphWith([SiteEndpoint::class => ['siteReport.site']]);
            },
            'subject',
        ]);

        return $this
            ->latest()
            ->paginate($itemsPerPage->value)
            ->withQueryString();
    }

    public function ofCollectorType(CollectorType $collectorType): self
    {
        return $this->where('collector', $collectorType);
    }

    public function ofTaskType(TaskType $taskType): self
    {
        return $this->where('task', $taskType);
    }

    public function running(): self
    {
        return $this->where('status', RunStatus::RUNNING);
    }

    public function runTypeFilterOptions(Translator $translator): FilterOptionCollection
    {
        $runTypeFilterOptions = new FilterOptionCollection();

        foreach (CollectorType::displayOrder() as $collectorType) {
            $runTypeFilterOptions->push(new FilterOption(
                Assert::string($translator->get($collectorType->labelKey())),
                $this
                    ->clone()
                    ->ofCollectorType($collectorType)
                    ->count(),
                RunTypeFilter::collectorTypeRouteParameters($collectorType),
                null,
            ));
        }

        foreach (TaskType::displayOrder() as $taskType) {
            $runTypeFilterOptions->push(new FilterOption(
                Assert::string($translator->get($taskType->labelKey())),
                $this
                    ->clone()
                    ->ofTaskType($taskType)
                    ->count(),
                RunTypeFilter::taskTypeRouteParameters($taskType),
                null,
            ));
        }

        return $runTypeFilterOptions;
    }
}
