<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\View\AlertRowTarget;
use Webmozart\Assert\Assert;

class AlertRowRequest extends FormRequest
{
    public const string TARGET_PARAMETER = 'target';

    public function alertRowTarget(): AlertRowTarget
    {
        return AlertRowTarget::from(Assert::string($this->validated(self::TARGET_PARAMETER)));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            self::TARGET_PARAMETER => [
                'required',
                Rule::enum(AlertRowTarget::class),
            ],
        ];
    }
}
