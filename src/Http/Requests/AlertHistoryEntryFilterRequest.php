<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Webmozart\Assert\Assert;

class AlertHistoryEntryFilterRequest extends FormRequest
{
    public function alertHistoryEntryFilter(AlertTypes $alertTypes): AlertHistoryEntryFilter
    {
        return new AlertHistoryEntryFilter($this->alertType($alertTypes), $this->entryType());
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(AlertTypes $alertTypes): array
    {
        return [
            AlertHistoryEntryFilter::ALERT_TYPE_PARAMETER => [
                'nullable',
                Rule::in($alertTypes->identifiers()),
            ],
            AlertHistoryEntryFilter::ENTRY_TYPE_PARAMETER => [
                'nullable',
                Rule::enum(AlertHistoryEntryType::class),
            ],
        ];
    }

    private function alertType(AlertTypes $alertTypes): ?AlertType
    {
        $alertTypeIdentifier = $this->validated(AlertHistoryEntryFilter::ALERT_TYPE_PARAMETER);

        if ($alertTypeIdentifier === null) {
            return null;
        }

        return $alertTypes->alertType(Assert::string($alertTypeIdentifier));
    }

    private function entryType(): ?AlertHistoryEntryType
    {
        $entryTypeValue = $this->validated(AlertHistoryEntryFilter::ENTRY_TYPE_PARAMETER);

        if ($entryTypeValue === null) {
            return null;
        }

        return AlertHistoryEntryType::from(Assert::string($entryTypeValue));
    }
}
