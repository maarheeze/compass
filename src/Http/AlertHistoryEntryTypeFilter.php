<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Models\Builders\AlertHistoryEntryBuilder;
use Maarheeze\Compass\View\Filter;
use Webmozart\Assert\Assert;

readonly class AlertHistoryEntryTypeFilter
{
    public const string ENTRY_TYPE_PARAMETER = 'entry-type';

    private function __construct(
        private ?AlertHistoryEntryType $alertHistoryEntryType,
    ) {
    }

    public static function everyType(): self
    {
        return new self(null);
    }

    public static function ofEntryType(AlertHistoryEntryType $alertHistoryEntryType): self
    {
        return new self($alertHistoryEntryType);
    }

    /**
     * @return array<string, string>
     */
    public static function entryTypeRouteParameters(AlertHistoryEntryType $alertHistoryEntryType): array
    {
        return [self::ENTRY_TYPE_PARAMETER => $alertHistoryEntryType->value];
    }

    public static function entryTypesFilter(FilterOptionCollection $entryTypeFilterOptions, Translator $translator): Filter
    {
        return new Filter(
            Assert::string($translator->get('compass::alert.entry_types')),
            [self::ENTRY_TYPE_PARAMETER],
            $entryTypeFilterOptions,
        );
    }

    public function alertHistoryEntries(AlertHistoryEntryBuilder $alertHistoryEntries): AlertHistoryEntryBuilder
    {
        if ($this->alertHistoryEntryType === null) {
            return $alertHistoryEntries;
        }

        return $alertHistoryEntries->ofType($this->alertHistoryEntryType);
    }
}
