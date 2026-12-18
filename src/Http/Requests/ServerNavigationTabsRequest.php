<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\View\ServerNavigationTab;
use Webmozart\Assert\Assert;

class ServerNavigationTabsRequest extends FormRequest
{
    public const string ACTIVE_PARAMETER = 'active';

    public function activeServerNavigationTab(): ?ServerNavigationTab
    {
        $activeServerNavigationTabValue = $this->validated(self::ACTIVE_PARAMETER);

        if ($activeServerNavigationTabValue === null) {
            return null;
        }

        return ServerNavigationTab::from(Assert::string($activeServerNavigationTabValue));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            self::ACTIVE_PARAMETER => [
                'nullable',
                Rule::enum(ServerNavigationTab::class),
            ],
        ];
    }
}
