<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components\Dependabot;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Maarheeze\Compass\Analyser\Dependabot\DependabotRulesChecker;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Models\Repository;

class UpdateEntryRow extends Component
{
    /** @var Collection<string, Collection<int, string>> */
    public readonly Collection $brokenRuleMessages;

    public function __construct(
        Repository $repository,
        public readonly DependabotUpdateEntry $dependabotUpdateEntry,
        DependabotRulesChecker $dependabotRulesChecker,
        private readonly ViewFactory $view,
    ) {
        $this->brokenRuleMessages = $dependabotRulesChecker->brokenRuleMessages($repository, $dependabotUpdateEntry);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.dependabot.update-entry-row');
    }
}
