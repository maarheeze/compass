<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Maarheeze\Compass\Collector\Drivers\GitHub\DependabotSecurityAlertsQuery;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubClient;
use Maarheeze\Compass\Collector\Drivers\GitHub\GitHubPersonalAccessToken;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\RequestBudget;
use Maarheeze\Compass\Collector\SecurityAlerts\CollectedSecurityAlert;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
use Webmozart\Assert\Assert;

test('security alerts ask for the open alerts of the organisation', function (): void {
    $organisation = fake()->slug();

    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([])]);

    $dependabotSecurityAlertsQuery = new DependabotSecurityAlertsQuery(
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        $organisation,
    );
    iterator_to_array($dependabotSecurityAlertsQuery->securityAlerts());

    $http->assertSent(static function (HttpRequest $request) use ($organisation): bool {
        return str_starts_with($request->url(), sprintf('https://api.github.com/orgs/%s/dependabot/alerts?', $organisation))
            && $request['state'] === 'open'
            && $request['per_page'] === '100';
    });
});

test('security alerts are the alerts github answers', function (): void {
    $repositoryFullName = sprintf('%s/%s', fake()->slug(), fake()->slug());
    $severity = Assert::isInstanceOf(
        fake()->randomElement(SecurityAlertSeverity::cases()),
        SecurityAlertSeverity::class,
    );
    $alertResponse = [
        'number' => fake()->numberBetween(1, 9999),
        'html_url' => fake()->url(),
        'created_at' => fake()->iso8601(),
        'repository' => ['full_name' => $repositoryFullName],
        'dependency' => [
            'package' => [
                'name' => fake()->slug(),
                'ecosystem' => Assert::string(fake()->randomElement(['composer', 'npm'])),
            ],
        ],
        'security_advisory' => [
            'severity' => $severity->value,
            'summary' => fake()->sentence(),
        ],
    ];

    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([$alertResponse])]);

    $dependabotSecurityAlertsQuery = new DependabotSecurityAlertsQuery(
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedSecurityAlertsPerPage = iterator_to_array($dependabotSecurityAlertsQuery->securityAlerts());

    expect($collectedSecurityAlertsPerPage[0]->sole())
        ->toEqual(new CollectedSecurityAlert(
            $repositoryFullName,
            sprintf('%s#%d', $repositoryFullName, $alertResponse['number']),
            $severity,
            $alertResponse['dependency']['package']['name'],
            $alertResponse['dependency']['package']['ecosystem'],
            $alertResponse['security_advisory']['summary'],
            $alertResponse['html_url'],
            CarbonImmutable::parse($alertResponse['created_at']),
        ));
});

test('security alerts follow the next page github links to', function (): void {
    $nextPageUrl = sprintf('https://api.github.com/organizations/%d/dependabot/alerts?after=%s', fake()->randomNumber(), fake()->sha1());

    $http = $this->application()->make(HttpFactory::class);
    $responseSequence = $http->sequence();
    $responseSequence->push([], 200, ['Link' => sprintf('<%s>; rel="next"', $nextPageUrl)]);
    $responseSequence->push([]);
    $http->fake(['*' => $responseSequence]);

    $dependabotSecurityAlertsQuery = new DependabotSecurityAlertsQuery(
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    iterator_to_array($dependabotSecurityAlertsQuery->securityAlerts());

    $http->assertSent(static function (HttpRequest $request) use ($nextPageUrl): bool {
        return $request->url() === $nextPageUrl;
    });
});

test('security alerts stop at a page github links no next page to', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([], 200, ['Link' => sprintf('<%s>; rel="prev"', fake()->url())])]);

    $dependabotSecurityAlertsQuery = new DependabotSecurityAlertsQuery(
        new GitHubClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            new GitHubPersonalAccessToken(fake()->sha1()),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    iterator_to_array($dependabotSecurityAlertsQuery->securityAlerts());

    $http->assertSentCount(1);
});
