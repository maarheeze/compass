<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubAppJsonWebToken;
use Webmozart\Assert\Assert;

test('encoded is signed with the private key of the app', function (): void {
    $privateKey = Assert::isInstanceOf(openssl_pkey_new(['private_key_bits' => 2048]), OpenSSLAsymmetricKey::class);
    openssl_pkey_export($privateKey, $privateKeyAsString);
    $publicKeyAsString = Assert::string(Assert::isArray(openssl_pkey_get_details($privateKey))['key']);

    $gitHubAppJsonWebToken = new GitHubAppJsonWebToken(fake()->numerify('######'), Assert::string($privateKeyAsString));
    $encoded = $gitHubAppJsonWebToken->encoded(CarbonImmutable::parse(fake()->iso8601()));

    [$encodedHeader, $encodedPayload, $encodedSignature] = explode('.', $encoded);
    $signature = Assert::string(base64_decode(strtr($encodedSignature, '-_', '+/')));
    $verified = openssl_verify(sprintf('%s.%s', $encodedHeader, $encodedPayload), $signature, $publicKeyAsString, OPENSSL_ALGO_SHA256);

    expect($verified)
        ->toBe(1);
});

test('encoded is issued by the app a minute ago and valid for nine minutes', function (): void {
    $appId = fake()->numerify('######');
    $now = CarbonImmutable::parse(fake()->iso8601());
    $privateKey = Assert::isInstanceOf(openssl_pkey_new(['private_key_bits' => 2048]), OpenSSLAsymmetricKey::class);
    openssl_pkey_export($privateKey, $privateKeyAsString);

    $gitHubAppJsonWebToken = new GitHubAppJsonWebToken($appId, Assert::string($privateKeyAsString));
    $encoded = $gitHubAppJsonWebToken->encoded($now);

    $encodedPayload = explode('.', $encoded)[1];
    $payload = json_decode(Assert::string(base64_decode(strtr($encodedPayload, '-_', '+/'))), true, 512, JSON_THROW_ON_ERROR);

    expect($payload)
        ->toBe([
            'iat' => $now->subSeconds(60)->getTimestamp(),
            'exp' => $now->addSeconds(540)->getTimestamp(),
            'iss' => $appId,
        ]);
});

test('encoded refuses a private key that cannot be read', function (): void {
    $gitHubAppJsonWebToken = new GitHubAppJsonWebToken(fake()->numerify('######'), fake()->sha1());

    $gitHubAppJsonWebToken->encoded(CarbonImmutable::parse(fake()->iso8601()));
})->throws(InvalidArgumentException::class);
