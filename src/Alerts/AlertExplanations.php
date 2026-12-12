<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\Translator;
use Webmozart\Assert\Assert;

use function array_unique;
use function array_values;
use function sprintf;

readonly class AlertExplanations
{
    public function __construct(
        private Application $application,
        private Filesystem $filesystem,
        private Translator $translator,
    ) {
    }

    public function explanation(AlertType $alertType): ?string
    {
        foreach ($this->explanationPaths($alertType) as $explanationPath) {
            if ($this->filesystem->exists($explanationPath)) {
                return $this->filesystem->get($explanationPath);
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function explanationPaths(AlertType $alertType): array
    {
        $namespaces = $this->translator->getLoader()->namespaces();
        Assert::keyExists($namespaces, 'compass');
        $packageLangPath = Assert::string($namespaces['compass']);

        $explanationPaths = [];

        foreach (array_values(array_unique([$this->translator->getLocale(), $this->translator->getFallback()])) as $locale) {
            $explanationPaths[] = $this->application->langPath(
                sprintf('vendor/compass/%s/alert-explanations/%s.md', $locale, $alertType->identifier()),
            );
            $explanationPaths[] = sprintf('%s/%s/alert-explanations/%s.md', $packageLangPath, $locale, $alertType->identifier());
        }

        return $explanationPaths;
    }
}
