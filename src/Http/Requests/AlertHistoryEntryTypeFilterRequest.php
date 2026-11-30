<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Http\AlertHistoryEntryTypeFilter;
use Webmozart\Assert\Assert;

class AlertHistoryEntryTypeFilterRequest extends FormRequest
{
    public function alertHistoryEntryTypeFilter(): AlertHistoryEntryTypeFilter
    {
        $entryTypeValue = $this->validated(AlertHistoryEntryTypeFilter::ENTRY_TYPE_PARAMETER);

        if ($entryTypeValue === null) {
            return AlertHistoryEntryTypeFilter::everyType();
        }

        return AlertHistoryEntryTypeFilter::ofEntryType(AlertHistoryEntryType::from(Assert::string($entryTypeValue)));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            AlertHistoryEntryTypeFilter::ENTRY_TYPE_PARAMETER => [
                'nullable',
                Rule::enum(AlertHistoryEntryType::class),
            ],
        ];
    }
}
