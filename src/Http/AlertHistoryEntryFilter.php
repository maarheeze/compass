<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Collections\AlertTypeCollection;
use Maarheeze\Compass\Models\Builders\AlertHistoryEntryBuilder;
use Maarheeze\Compass\View\Filter;
use Webmozart\Assert\Assert;

readonly class AlertHistoryEntryFilter
{
    public const string ALERT_TYPE_PARAMETER = 'alert-type';
    public const string ENTRY_TYPE_PARAMETER = 'entry-type';

    public function __construct(
        public ?AlertType $alertType,
        public ?AlertHistoryEntryType $entryType,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public static function alertTypeRouteParameters(AlertType $alertType): array
    {
        return [self::ALERT_TYPE_PARAMETER => $alertType->identifier()];
    }

    /**
     * @return array<string, string>
     */
    public static function entryTypeRouteParameters(AlertHistoryEntryType $entryType): array
    {
        return [self::ENTRY_TYPE_PARAMETER => $entryType->value];
    }

    public function alertHistoryEntries(AlertHistoryEntryBuilder $alertHistoryEntries): AlertHistoryEntryBuilder
    {
        return $this->alertHistoryEntriesOfEntryType($this->alertHistoryEntriesOfAlertType($alertHistoryEntries));
    }

    public function alertTypesFilter(
        AlertHistoryEntryBuilder $alertHistoryEntries,
        AlertTypeCollection $alertTypes,
        Translator $translator,
    ): Filter {
        return new Filter(
            Assert::string($translator->get('compass::alert.alert_types')),
            [self::ALERT_TYPE_PARAMETER],
            $this->alertHistoryEntriesOfEntryType($alertHistoryEntries)->alertTypeFilterOptions($alertTypes, $translator),
        );
    }

    public function entryTypesFilter(AlertHistoryEntryBuilder $alertHistoryEntries, Translator $translator): Filter
    {
        return new Filter(
            Assert::string($translator->get('compass::alert.entry_types')),
            [self::ENTRY_TYPE_PARAMETER],
            $this->alertHistoryEntriesOfAlertType($alertHistoryEntries)->entryTypeFilterOptions($translator),
        );
    }

    private function alertHistoryEntriesOfAlertType(AlertHistoryEntryBuilder $alertHistoryEntries): AlertHistoryEntryBuilder
    {
        if ($this->alertType === null) {
            return $alertHistoryEntries;
        }

        return $alertHistoryEntries->ofAlertType($this->alertType);
    }

    private function alertHistoryEntriesOfEntryType(AlertHistoryEntryBuilder $alertHistoryEntries): AlertHistoryEntryBuilder
    {
        if ($this->entryType === null) {
            return $alertHistoryEntries;
        }

        return $alertHistoryEntries->ofType($this->entryType);
    }
}
