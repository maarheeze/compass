<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\Http\LinkedRepositoryFilter;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

class LinkedRepositoryFilterRequest extends FormRequest
{
    public function linkedRepositoryFilter(): LinkedRepositoryFilter
    {
        if ($this->validated(LinkedRepositoryFilter::WITHOUT_REPOSITORY_PARAMETER) !== null) {
            return LinkedRepositoryFilter::withoutRepository();
        }

        $repositoryId = $this->validated(LinkedRepositoryFilter::REPOSITORY_PARAMETER);

        if ($repositoryId === null) {
            return LinkedRepositoryFilter::everyRepository();
        }

        return LinkedRepositoryFilter::ofRepository(
            Repository::query()
                ->whereKey(Uuid::fromString(Assert::string($repositoryId)))
                ->firstOrFail(),
        );
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            LinkedRepositoryFilter::REPOSITORY_PARAMETER => [
                'nullable',
                'uuid',
                Rule::exists(Repository::class, 'id'),
            ],
            LinkedRepositoryFilter::WITHOUT_REPOSITORY_PARAMETER => [
                'nullable',
                Rule::in([LinkedRepositoryFilter::WITHOUT_REPOSITORY_VALUE]),
            ],
        ];
    }
}
