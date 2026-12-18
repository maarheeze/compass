<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\View\OperationNavigationTab;
use Webmozart\Assert\Assert;

class OperationNavigationTabsRequest extends FormRequest
{
    public const string ACTIVE_PARAMETER = 'active';

    public function activeOperationNavigationTab(): ?OperationNavigationTab
    {
        $activeOperationNavigationTabValue = $this->validated(self::ACTIVE_PARAMETER);

        if ($activeOperationNavigationTabValue === null) {
            return null;
        }

        return OperationNavigationTab::from(Assert::string($activeOperationNavigationTabValue));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            self::ACTIVE_PARAMETER => [
                'nullable',
                Rule::enum(OperationNavigationTab::class),
            ],
        ];
    }
}
