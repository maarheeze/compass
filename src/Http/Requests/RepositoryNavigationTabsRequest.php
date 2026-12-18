<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\View\RepositoryNavigationTab;
use Webmozart\Assert\Assert;

class RepositoryNavigationTabsRequest extends FormRequest
{
    public const string ACTIVE_PARAMETER = 'active';

    public function activeRepositoryNavigationTab(): ?RepositoryNavigationTab
    {
        $activeRepositoryNavigationTabValue = $this->validated(self::ACTIVE_PARAMETER);

        if ($activeRepositoryNavigationTabValue === null) {
            return null;
        }

        return RepositoryNavigationTab::from(Assert::string($activeRepositoryNavigationTabValue));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            self::ACTIVE_PARAMETER => [
                'nullable',
                Rule::enum(RepositoryNavigationTab::class),
            ],
        ];
    }
}
