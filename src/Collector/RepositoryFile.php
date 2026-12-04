<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

enum RepositoryFile: string
{
    case COMPOSER_JSON = 'composer.json';
    case COMPOSER_LOCK = 'composer.lock';
    case DEPENDABOT_YML = 'dependabot.yml';
    case PACKAGE_JSON = 'package.json';
    case PACKAGE_LOCK = 'package-lock.json';
}
