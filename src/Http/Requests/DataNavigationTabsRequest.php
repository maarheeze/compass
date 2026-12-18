<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\View\DataNavigationTab;
use Webmozart\Assert\Assert;

class DataNavigationTabsRequest extends FormRequest
{
    public const string ACTIVE_PARAMETER = 'active';

    public function activeDataNavigationTab(): ?DataNavigationTab
    {
        $activeDataNavigationTabValue = $this->validated(self::ACTIVE_PARAMETER);

        if ($activeDataNavigationTabValue === null) {
            return null;
        }

        return DataNavigationTab::from(Assert::string($activeDataNavigationTabValue));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            self::ACTIVE_PARAMETER => [
                'nullable',
                Rule::enum(DataNavigationTab::class),
            ],
        ];
    }
}
