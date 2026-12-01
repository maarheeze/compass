<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Composer\Semver\VersionParser;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

use function sprintf;

class Footer extends Component
{
    private const string DEVELOPMENT_STABILITY = 'dev';
    private const string REPOSITORY_URL = 'https://github.com/maarheeze/compass';

    public readonly string $issuesUrl;
    public readonly string $organisationUrl;
    public readonly ?string $releaseUrl;
    public readonly string $repositoryUrl;

    public function __construct(
        public readonly string $compassVersion,
        public readonly string $organisation,
        private readonly ViewFactory $view,
    ) {
        $this->issuesUrl = sprintf('%s/issues', self::REPOSITORY_URL);
        $this->organisationUrl = sprintf('https://github.com/%s', $organisation);
        $this->releaseUrl = $this->compassReleaseUrl($compassVersion);
        $this->repositoryUrl = self::REPOSITORY_URL;
    }

    public function render(): View
    {
        return $this->view->make('compass::components.footer');
    }

    private function compassReleaseUrl(string $compassVersion): ?string
    {
        if (VersionParser::parseStability($compassVersion) === self::DEVELOPMENT_STABILITY) {
            return null;
        }

        return sprintf('%s/releases/tag/%s', self::REPOSITORY_URL, $compassVersion);
    }
}
