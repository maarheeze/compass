<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\View\RunTypeLabel;
use Webmozart\Assert\Assert;

use function sprintf;

class RunLabel extends Component
{
    public readonly string $label;

    public function __construct(
        Run $run,
        private readonly RunTypeLabel $runTypeLabel,
        private readonly ViewFactory $view,
    ) {
        $this->label = $this->runLabel($run);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.run-label');
    }

    private function runLabel(Run $run): string
    {
        $runTypeLabel = $this->runTypeLabel($run);

        if ($run->subject === null) {
            return $runTypeLabel;
        }

        return sprintf('%s · %s', $runTypeLabel, $run->subject->name);
    }

    private function runTypeLabel(Run $run): string
    {
        if ($run->collector === null) {
            return $this->runTypeLabel->taskLabel(Assert::isInstanceOf($run->task, TaskType::class));
        }

        return $this->runTypeLabel->collectorLabel(Assert::string($run->source), $run->collector);
    }
}
