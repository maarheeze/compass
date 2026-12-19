<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Models\Builders\IssueBuilder;
use Maarheeze\Compass\View\Filter;
use Webmozart\Assert\Assert;

readonly class IssuePriorityFilter
{
    public const string PRIORITY_PARAMETER = 'priority';
    public const string UNPRIORITISED_PARAMETER = 'unprioritised';
    public const string UNPRIORITISED_VALUE = 'true';

    private function __construct(
        private IssuePriority|Unprioritised|null $selection,
    ) {
    }

    public static function everyPriority(): self
    {
        return new self(null);
    }

    public static function ofIssuePriority(IssuePriority $issuePriority): self
    {
        return new self($issuePriority);
    }

    public static function unprioritised(): self
    {
        return new self(new Unprioritised());
    }

    public static function issuePrioritiesFilter(
        FilterOptionCollection $issuePriorityFilterOptions,
        Translator $translator,
    ): Filter {
        return new Filter(
            Assert::string($translator->get('compass::issue.priorities')),
            [self::PRIORITY_PARAMETER, self::UNPRIORITISED_PARAMETER],
            $issuePriorityFilterOptions,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function issuePriorityRouteParameters(IssuePriority $issuePriority): array
    {
        return [self::PRIORITY_PARAMETER => $issuePriority->value];
    }

    /**
     * @return array<string, string>
     */
    public static function unprioritisedRouteParameters(): array
    {
        return [self::UNPRIORITISED_PARAMETER => self::UNPRIORITISED_VALUE];
    }

    public function issues(IssueBuilder $issues): IssueBuilder
    {
        return match (true) {
            $this->selection instanceof IssuePriority => $issues->ofIssuePriority($this->selection),
            $this->selection instanceof Unprioritised => $issues->unprioritised(),
            default => $issues,
        };
    }
}
