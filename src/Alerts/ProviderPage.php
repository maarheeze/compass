<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

interface ProviderPage
{
    public function providerPageTranslationKey(): string;

    public function providerPageUrl(AlertSubject $alertSubject): ?string;
}
