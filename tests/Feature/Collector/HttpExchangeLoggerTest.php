<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Log\Logger;
use Illuminate\Log\LogManager;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Monolog\Handler\TestHandler;
use Monolog\Logger as MonologLogger;
use Psr\Log\LogLevel;
use Webmozart\Assert\Assert;

test('exchange is logged without the token it was sent with', function (): void {
    $channel = fake()->slug();
    $this->application()
        ->make(Repository::class)
        ->set(sprintf('logging.channels.%s', $channel), [
            'driver' => 'monolog',
            'handler' => TestHandler::class,
            'level' => LogLevel::DEBUG,
        ]);
    $this->setConfiguration('compass.log_channel', $channel);
    $token = fake()->sha1();

    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([])]);

    $httpExchangeLogger = $this->application()->make(HttpExchangeLogger::class);
    $http
        ->withMiddleware($httpExchangeLogger)
        ->withToken($token)
        ->get(fake()->url());

    $logger = Assert::isInstanceOf($this->application()
        ->make(LogManager::class)
        ->channel($channel), Logger::class);
    $monologLogger = Assert::isInstanceOf($logger->getLogger(), MonologLogger::class);
    $testHandler = Assert::isInstanceOf($monologLogger->getHandlers()[0], TestHandler::class);

    expect($testHandler->hasDebugRecords())
        ->toBeTrue()
        ->and(json_encode($testHandler->getRecords(), JSON_THROW_ON_ERROR))
        ->not
        ->toContain($token);
});

test('exchange is logged without the bodies it carried', function (): void {
    $channel = fake()->slug();
    $this->application()
        ->make(Repository::class)
        ->set(sprintf('logging.channels.%s', $channel), [
            'driver' => 'monolog',
            'handler' => TestHandler::class,
            'level' => LogLevel::DEBUG,
        ]);
    $this->setConfiguration('compass.log_channel', $channel);
    $requestBody = fake()->sha1();
    $responseBody = fake()->sha1();

    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response($responseBody)]);

    $httpExchangeLogger = $this->application()->make(HttpExchangeLogger::class);
    $http
        ->withMiddleware($httpExchangeLogger)
        ->withBody($requestBody)
        ->post(fake()->url());

    $logger = Assert::isInstanceOf($this->application()
        ->make(LogManager::class)
        ->channel($channel), Logger::class);
    $monologLogger = Assert::isInstanceOf($logger->getLogger(), MonologLogger::class);
    $testHandler = Assert::isInstanceOf($monologLogger->getHandlers()[0], TestHandler::class);
    $loggedRecords = json_encode($testHandler->getRecords(), JSON_THROW_ON_ERROR);

    expect($testHandler->hasDebugRecords())
        ->toBeTrue()
        ->and($loggedRecords)
        ->not
        ->toContain($requestBody)
        ->and($loggedRecords)
        ->not
        ->toContain($responseBody);
});
