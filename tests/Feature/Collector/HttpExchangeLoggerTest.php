<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Log\LogManager;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Monolog\Handler\TestHandler;
use Psr\Log\LogLevel;

test('exchange is logged without the token it was sent with', function (): void {
    $channel = fake()->slug();
    $this->app->make(Repository::class)->set(sprintf('logging.channels.%s', $channel), [
        'driver' => 'monolog',
        'handler' => TestHandler::class,
        'level' => LogLevel::DEBUG,
    ]);
    $this->setConfiguration('compass.log_channel', $channel);
    $token = fake()->sha1();

    $http = $this->app->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([])]);

    $httpExchangeLogger = $this->app->make(HttpExchangeLogger::class);
    $http
        ->withMiddleware($httpExchangeLogger)
        ->withToken($token)
        ->get(fake()->url());

    $testHandler = $this->app
        ->make(LogManager::class)
        ->channel($channel)
        ->getLogger()
        ->getHandlers()[0];

    expect($testHandler->hasDebugRecords())
        ->toBeTrue()
        ->and(json_encode($testHandler->getRecords(), JSON_THROW_ON_ERROR))
        ->not
        ->toContain($token);
});
