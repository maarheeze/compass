<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Pagination\LengthAwarePaginator;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Collections\AlertHistoryEntryCollection;
use Maarheeze\Compass\Collections\AlertTypeCollection;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Maarheeze\Compass\View\FilterOption;
use Webmozart\Assert\Assert;

/**
 * @extends Builder<AlertHistoryEntry>
 */
class AlertHistoryEntryBuilder extends Builder
{
    public function alertTypeFilterOptions(AlertTypeCollection $alertTypes, Translator $translator): FilterOptionCollection
    {
        $alertTypeFilterOptions = new FilterOptionCollection();

        foreach ($alertTypes as $alertType) {
            $alertTypeFilterOptions->push(new FilterOption(
                Assert::string($translator->get($alertType->translationKey())),
                $this
                    ->clone()
                    ->ofAlertType($alertType)
                    ->count(),
                AlertHistoryEntryFilter::alertTypeRouteParameters($alertType),
                null,
            ));
        }

        return $alertTypeFilterOptions->sortedByLabel();
    }

    public function entryTypeFilterOptions(Translator $translator): FilterOptionCollection
    {
        $entryTypeFilterOptions = new FilterOptionCollection();

        foreach (AlertHistoryEntryType::cases() as $entryType) {
            $entryTypeFilterOptions->push(new FilterOption(
                Assert::string($translator->get($entryType->labelKey())),
                $this
                    ->clone()
                    ->ofType($entryType)
                    ->count(),
                AlertHistoryEntryFilter::entryTypeRouteParameters($entryType),
                null,
            ));
        }

        return $entryTypeFilterOptions->sortedByLabel();
    }

    public function listed(): AlertHistoryEntryCollection
    {
        return Assert::isInstanceOf(
            $this
                ->with('user')
                ->latest('occurred_at')
                ->get(),
            AlertHistoryEntryCollection::class,
        );
    }

    /**
     * @return LengthAwarePaginator<int, AlertHistoryEntry>
     */
    public function listedPage(ItemsPerPage $itemsPerPage): LengthAwarePaginator
    {
        $this->with([
            'alert' => static function (BelongsTo $alertRelation): void {
                Assert::isInstanceOf($alertRelation->getQuery(), AlertBuilder::class)->withSubject();
            },
            'user',
        ]);

        return $this
            ->whereHas('alert')
            ->latest('occurred_at')
            ->paginate($itemsPerPage->value)
            ->withQueryString();
    }

    public function ofAlertsOf(AlertSubject $alertSubject): self
    {
        return $this->whereIn('alert_id', $alertSubject->alertsIncludingChildren()->select('id'));
    }

    public function ofAlertType(AlertType $alertType): self
    {
        return $this->whereRelation('alert', 'alert_type_identifier', $alertType->identifier());
    }

    public function ofType(AlertHistoryEntryType $alertHistoryEntryType): self
    {
        return $this->where('type', $alertHistoryEntryType);
    }
}
