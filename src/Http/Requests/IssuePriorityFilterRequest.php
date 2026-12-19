<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Http\IssuePriorityFilter;
use Webmozart\Assert\Assert;

class IssuePriorityFilterRequest extends FormRequest
{
    public function issuePriorityFilter(): IssuePriorityFilter
    {
        if ($this->validated(IssuePriorityFilter::UNPRIORITISED_PARAMETER) !== null) {
            return IssuePriorityFilter::unprioritised();
        }

        $issuePriorityValue = $this->validated(IssuePriorityFilter::PRIORITY_PARAMETER);

        if ($issuePriorityValue === null) {
            return IssuePriorityFilter::everyPriority();
        }

        return IssuePriorityFilter::ofIssuePriority(IssuePriority::from(Assert::string($issuePriorityValue)));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            IssuePriorityFilter::PRIORITY_PARAMETER => [
                'nullable',
                Rule::enum(IssuePriority::class),
            ],
            IssuePriorityFilter::UNPRIORITISED_PARAMETER => [
                'nullable',
                Rule::in([IssuePriorityFilter::UNPRIORITISED_VALUE]),
            ],
        ];
    }
}
