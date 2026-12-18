<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\View\SiteNavigationTab;
use Webmozart\Assert\Assert;

class SiteNavigationTabsRequest extends FormRequest
{
    public const string ACTIVE_PARAMETER = 'active';

    public function activeSiteNavigationTab(): ?SiteNavigationTab
    {
        $activeSiteNavigationTabValue = $this->validated(self::ACTIVE_PARAMETER);

        if ($activeSiteNavigationTabValue === null) {
            return null;
        }

        return SiteNavigationTab::from(Assert::string($activeSiteNavigationTabValue));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            self::ACTIVE_PARAMETER => [
                'nullable',
                Rule::enum(SiteNavigationTab::class),
            ],
        ];
    }
}
