<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Http\AlertTypeFilter;
use Webmozart\Assert\Assert;

class AlertTypeFilterRequest extends FormRequest
{
    public function alertTypeFilter(AlertTypes $alertTypes): AlertTypeFilter
    {
        $alertTypeIdentifier = $this->validated(AlertTypeFilter::ALERT_TYPE_PARAMETER);

        if ($alertTypeIdentifier === null) {
            return AlertTypeFilter::everyType();
        }

        return AlertTypeFilter::ofAlertType($alertTypes->alertType(Assert::string($alertTypeIdentifier)));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(AlertTypes $alertTypes): array
    {
        return [
            AlertTypeFilter::ALERT_TYPE_PARAMETER => [
                'nullable',
                Rule::in($alertTypes->identifiers()),
            ],
        ];
    }
}
