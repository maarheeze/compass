<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Types;

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypeGroup;
use Maarheeze\Compass\Alerts\ProviderPage;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

use function sprintf;

readonly class DependabotUpdateFailed implements AlertType, ProviderPage
{
    public function group(): AlertTypeGroup
    {
        return AlertTypeGroup::DEPENDABOT;
    }

    public function identifier(): string
    {
        return 'dependabot-update-failed';
    }

    public function level(): AlertLevel
    {
        return AlertLevel::WARNING;
    }

    public function providerPageTranslationKey(): string
    {
        return 'compass::alert-type.dependabot-update-failed-provider-page';
    }

    public function providerPageUrl(AlertSubject $alertSubject): ?string
    {
        $repository = Assert::isInstanceOf($alertSubject, Repository::class);

        if ($repository->source_url === null) {
            return null;
        }

        return sprintf('%s/network/updates', $repository->source_url);
    }

    public function resolvesAutomatically(): bool
    {
        return false;
    }

    public function translationKey(): string
    {
        return 'compass::alert-type.dependabot-update-failed';
    }
}
