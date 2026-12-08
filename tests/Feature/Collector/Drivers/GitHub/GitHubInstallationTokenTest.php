<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubAppJsonWebToken;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubInstallationToken;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubQueryFailed;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\RequestBudget;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;
use Webmozart\Assert\Assert;

test('token is the token github answers for the installation', function (): void {
    $installationToken = fake()->sha1();
    $privateKey = Assert::isInstanceOf(openssl_pkey_new(['private_key_bits' => 2048]), OpenSSLAsymmetricKey::class);
    openssl_pkey_export($privateKey, $privateKeyAsString);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'token' => $installationToken,
        'expires_at' => CarbonImmutable::now()->addHour()->toIso8601ZuluString(),
    ], 201),
    ]);

    $gitHubInstallationToken = new GitHubInstallationToken(
        $this->application()->make(CacheRepository::class),
        $this->application()->make(ClockInterface::class),
        $this->application()->make(CollectorLogger::class),
        new GitHubAppJsonWebToken(fake()->numerify('######'), Assert::string($privateKeyAsString)),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        fake()->numerify('########'),
        new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        fake()->slug(),
    );
    $token = $gitHubInstallationToken->token();

    expect($token)
        ->toBe($installationToken);
});

test('token is asked for the installation with the token of the app', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $installationId = fake()->numerify('########');
    $privateKey = Assert::isInstanceOf(openssl_pkey_new(['private_key_bits' => 2048]), OpenSSLAsymmetricKey::class);
    openssl_pkey_export($privateKey, $privateKeyAsString);
    $gitHubAppJsonWebToken = new GitHubAppJsonWebToken(fake()->numerify('######'), Assert::string($privateKeyAsString));
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'token' => fake()->sha1(),
        'expires_at' => CarbonImmutable::now()->addHour()->toIso8601ZuluString(),
    ], 201),
    ]);

    $gitHubInstallationToken = new GitHubInstallationToken(
        $this->application()->make(CacheRepository::class),
        $this->application()->make(ClockInterface::class),
        $this->application()->make(CollectorLogger::class),
        $gitHubAppJsonWebToken,
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        $installationId,
        new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        fake()->slug(),
    );
    $gitHubInstallationToken->token();

    $http->assertSent(static function (HttpRequest $request) use ($gitHubAppJsonWebToken, $installationId, $now): bool {
        return $request->method() === 'POST'
            && $request->url() === sprintf('https://api.github.com/app/installations/%s/access_tokens', $installationId)
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $gitHubAppJsonWebToken->encoded($now)));
    });
});

test('token is taken from the cache while it is not about to expire', function (): void {
    $privateKey = Assert::isInstanceOf(openssl_pkey_new(['private_key_bits' => 2048]), OpenSSLAsymmetricKey::class);
    openssl_pkey_export($privateKey, $privateKeyAsString);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'token' => fake()->sha1(),
        'expires_at' => CarbonImmutable::now()->addHour()->toIso8601ZuluString(),
    ], 201),
    ]);

    $gitHubInstallationToken = new GitHubInstallationToken(
        $this->application()->make(CacheRepository::class),
        $this->application()->make(ClockInterface::class),
        $this->application()->make(CollectorLogger::class),
        new GitHubAppJsonWebToken(fake()->numerify('######'), Assert::string($privateKeyAsString)),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        fake()->numerify('########'),
        new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        fake()->slug(),
    );
    $firstToken = $gitHubInstallationToken->token();
    $secondToken = $gitHubInstallationToken->token();

    $http->assertSentCount(1);
    expect($secondToken)
        ->toBe($firstToken);
});

test('token is asked again when it expires within five minutes', function (): void {
    $privateKey = Assert::isInstanceOf(openssl_pkey_new(['private_key_bits' => 2048]), OpenSSLAsymmetricKey::class);
    openssl_pkey_export($privateKey, $privateKeyAsString);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'token' => fake()->sha1(),
        'expires_at' => CarbonImmutable::now()->addSeconds(fake()->numberBetween(1, 290))->toIso8601ZuluString(),
    ], 201),
    ]);

    $gitHubInstallationToken = new GitHubInstallationToken(
        $this->application()->make(CacheRepository::class),
        $this->application()->make(ClockInterface::class),
        $this->application()->make(CollectorLogger::class),
        new GitHubAppJsonWebToken(fake()->numerify('######'), Assert::string($privateKeyAsString)),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        fake()->numerify('########'),
        new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        fake()->slug(),
    );
    $gitHubInstallationToken->token();
    $gitHubInstallationToken->token();

    $http->assertSentCount(2);
});

test('token throws when github refuses the request', function (): void {
    $privateKey = Assert::isInstanceOf(openssl_pkey_new(['private_key_bits' => 2048]), OpenSSLAsymmetricKey::class);
    openssl_pkey_export($privateKey, $privateKeyAsString);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 401)]);

    $gitHubInstallationToken = new GitHubInstallationToken(
        $this->application()->make(CacheRepository::class),
        $this->application()->make(ClockInterface::class),
        $this->application()->make(CollectorLogger::class),
        new GitHubAppJsonWebToken(fake()->numerify('######'), Assert::string($privateKeyAsString)),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        fake()->numerify('########'),
        new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        fake()->slug(),
    );
    $gitHubInstallationToken->token();
})->throws(GitHubQueryFailed::class);

test('token throws when github cannot be reached', function (): void {
    $privateKey = Assert::isInstanceOf(openssl_pkey_new(['private_key_bits' => 2048]), OpenSSLAsymmetricKey::class);
    openssl_pkey_export($privateKey, $privateKeyAsString);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::failedConnection()]);

    $gitHubInstallationToken = new GitHubInstallationToken(
        $this->application()->make(CacheRepository::class),
        $this->application()->make(ClockInterface::class),
        $this->application()->make(CollectorLogger::class),
        new GitHubAppJsonWebToken(fake()->numerify('######'), Assert::string($privateKeyAsString)),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        fake()->numerify('########'),
        new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        fake()->slug(),
    );
    $gitHubInstallationToken->token();
})->throws(GitHubQueryFailed::class);
