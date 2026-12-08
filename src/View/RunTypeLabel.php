<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View;

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\TaskType;
use Webmozart\Assert\Assert;

use function sprintf;

readonly class RunTypeLabel
{
    public function __construct(
        private Translator $translator,
    ) {
    }

    public function collectorLabel(string $source, CollectorType $collectorType): string
    {
        return sprintf('%s · %s', $source, $this->translatedLabel($collectorType));
    }

    public function taskLabel(TaskType $taskType): string
    {
        return $this->translatedLabel($taskType);
    }

    private function translatedLabel(LabelledEnum $labelledEnum): string
    {
        return Assert::string($this->translator->get($labelledEnum->labelKey()));
    }
}
