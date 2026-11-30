<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\ClientSourceRouteParameter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

test('source is a source whose driver inspects sites', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);

    $clientSourceRouteParameter = $this->application()->make(ClientSourceRouteParameter::class);

    expect($clientSourceRouteParameter->source($source))
        ->toBe($source);
});

test('source is not found for a source that does not exist', function (): void {
    $this->setConfiguration('compass.sources', []);

    $clientSourceRouteParameter = $this->application()->make(ClientSourceRouteParameter::class);
    $clientSourceRouteParameter->source(fake()->slug());
})->throws(NotFoundHttpException::class);

test('source is not found for a source whose driver does not inspect sites', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);

    $clientSourceRouteParameter = $this->application()->make(ClientSourceRouteParameter::class);
    $clientSourceRouteParameter->source($source);
})->throws(NotFoundHttpException::class);
