<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\GitHub;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use LogicException;
use Webmozart\Assert\Assert;

use function base64_encode;
use function json_encode;
use function openssl_pkey_get_private;
use function openssl_sign;
use function rtrim;
use function sprintf;
use function strtr;

use const JSON_THROW_ON_ERROR;
use const OPENSSL_ALGO_SHA256;

readonly class GitHubAppJsonWebToken
{
    private const int ISSUED_SECONDS_AGO = 60;
    private const int VALID_SECONDS = 540;

    public function __construct(
        private string $appId,
        private string $privateKey,
    ) {
    }

    public function encoded(CarbonImmutable $now): string
    {
        $signingInput = sprintf(
            '%s.%s',
            $this->getBase64UrlEncoded(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR)),
            $this->getBase64UrlEncoded(json_encode([
                'iat' => $now->subSeconds(self::ISSUED_SECONDS_AGO)->getTimestamp(),
                'exp' => $now->addSeconds(self::VALID_SECONDS)->getTimestamp(),
                'iss' => $this->appId,
            ], JSON_THROW_ON_ERROR)),
        );

        return sprintf('%s.%s', $signingInput, $this->getBase64UrlEncoded($this->getSignature($signingInput)));
    }

    private function getBase64UrlEncoded(string $text): string
    {
        return rtrim(strtr(base64_encode($text), '+/', '-_'), '=');
    }

    private function getSignature(string $signingInput): string
    {
        $privateKey = openssl_pkey_get_private($this->privateKey);

        if ($privateKey === false) {
            throw new InvalidArgumentException('The private key of the GitHub App cannot be read.');
        }

        $signature = '';

        if (!openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new LogicException('The GitHub App token cannot be signed.');
        }

        return Assert::string($signature);
    }
}
