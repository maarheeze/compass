<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\StringRule;
use Illuminate\Validation\Rules\Unique;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;
use Webmozart\Assert\Assert;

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
     * @return array<string, list<Enum|string|StringRule|Unique>>
     */
    public function rules(): array
    {
        return [
            'check' => [
                'required',
                Rule::enum(SiteClientSettingsCheck::class),
            ],
            'key' => [
                Rule::nullable(),
                Rule::string()->min(8)->max(255),
                Rule::unique(SiteClientSettings::class, 'key')->ignore($this->site()->id, 'site_id'),
            ],
            'path' => [
                Rule::nullable(),
                Rule::string()->startsWith('/')->max(255),
            ],
        ];
    }

    private function site(): Site
    {
        $site = $this->route('site');
        Assert::isInstanceOf($site, Site::class);

        return $site;
    }
}
