<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Maarheeze\Compass\Authentication\MembershipNotAnswered;
use Maarheeze\Compass\Authentication\OrganisationMembership;
use Symfony\Component\HttpFoundation\Response;

test('is active member is true for an active membership', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(['state' => 'active'])]);

    $organisationMembership = $this->application()->make(OrganisationMembership::class);
    $isActiveMember = $organisationMembership->isActiveMember(fake()->sha1());

    expect($isActiveMember)
        ->toBeTrue();
});

test('is active member is false for a pending membership', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(['state' => 'pending'])]);

    $organisationMembership = $this->application()->make(OrganisationMembership::class);
    $isActiveMember = $organisationMembership->isActiveMember(fake()->sha1());

    expect($isActiveMember)
        ->toBeFalse();
});

test('is active member is false when github refuses the membership', function (int $status): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, $status)]);

    $organisationMembership = $this->application()->make(OrganisationMembership::class);
    $isActiveMember = $organisationMembership->isActiveMember(fake()->sha1());

    expect($isActiveMember)
        ->toBeFalse();
})->with([
    'a revoked token' => Response::HTTP_UNAUTHORIZED,
    'a forbidden membership' => Response::HTTP_FORBIDDEN,
    'no membership' => Response::HTTP_NOT_FOUND,
]);

test('is active member is not answered when github fails', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, Response::HTTP_INTERNAL_SERVER_ERROR)]);

    $organisationMembership = $this->application()->make(OrganisationMembership::class);
    $organisationMembership->isActiveMember(fake()->sha1());
})->throws(MembershipNotAnswered::class);

test('is active member is not answered when github refuses for the rate limit', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response(null, Response::HTTP_FORBIDDEN, ['x-ratelimit-remaining' => '0']),
        ]);

    $organisationMembership = $this->application()->make(OrganisationMembership::class);
    $organisationMembership->isActiveMember(fake()->sha1());
})->throws(MembershipNotAnswered::class);

test('is active member is not answered when github cannot be reached', function (): void {
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::failedConnection()]);

    $organisationMembership = $this->application()->make(OrganisationMembership::class);
    $organisationMembership->isActiveMember(fake()->sha1());
})->throws(MembershipNotAnswered::class);

test('is active member asks github for the membership of the organisation with the token', function (): void {
    $organisation = fake()->slug();
    $this->setConfiguration('compass.authentication.github.organisation', $organisation);
    $githubToken = fake()->sha1();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['state' => 'active'])]);

    $organisationMembership = $this->application()->make(OrganisationMembership::class);
    $organisationMembership->isActiveMember($githubToken);

    $http->assertSent(static function (HttpRequest $request) use ($githubToken, $organisation): bool {
        return $request->url() === sprintf('https://api.github.com/user/memberships/orgs/%s', $organisation)
            && $request->hasHeader('Authorization', sprintf('Bearer %s', $githubToken));
    });
});
