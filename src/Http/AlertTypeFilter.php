<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Models\Builders\AlertHistoryEntryBuilder;
use Maarheeze\Compass\View\Filter;
use Webmozart\Assert\Assert;

readonly class AlertTypeFilter
{
    public const string ALERT_TYPE_PARAMETER = 'alert-type';

    private function __construct(
        private ?AlertType $alertType,
    ) {
    }

    public static function everyType(): self
    {
        return new self(null);
    }

    public static function ofAlertType(AlertType $alertType): self
    {
        return new self($alertType);
    }

    /**
     * @return array<string, string>
     */
    public static function alertTypeRouteParameters(AlertType $alertType): array
    {
        return [self::ALERT_TYPE_PARAMETER => $alertType->identifier()];
    }

    public static function alertTypesFilter(FilterOptionCollection $alertTypeFilterOptions, Translator $translator): Filter
    {
        return new Filter(
            Assert::string($translator->get('compass::alert.alert_types')),
            [self::ALERT_TYPE_PARAMETER],
            $alertTypeFilterOptions,
        );
    }

    public function alertHistoryEntries(AlertHistoryEntryBuilder $alertHistoryEntries): AlertHistoryEntryBuilder
    {
        if ($this->alertType === null) {
            return $alertHistoryEntries;
        }

        return $alertHistoryEntries->ofAlertType($this->alertType);
    }
}
