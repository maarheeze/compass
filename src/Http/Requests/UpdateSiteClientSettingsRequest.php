<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\StringRule;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;

class UpdateSiteClientSettingsRequest extends FormRequest
{
    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'path.starts_with' => 'The path must start with a /.',
        ];
    }

    /**
     * @return array<string, list<Enum|string|StringRule>>
     */
    public function rules(): array
    {
        return [
            'check' => [
                'required',
                Rule::enum(SiteClientSettingsCheck::class),
            ],
            'path' => [
                Rule::nullable(),
                Rule::string()->startsWith('/')->max(255),
            ],
        ];
    }
}
