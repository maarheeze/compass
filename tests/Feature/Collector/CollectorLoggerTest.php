<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use Illuminate\Log\Logger;
use Illuminate\Log\LogManager;
use Maarheeze\Compass\Collector\CollectorLogger;
use Monolog\Handler\TestHandler;
use Monolog\Logger as MonologLogger;
use Psr\Log\LogLevel;
use Webmozart\Assert\Assert;

test('log writes the record to the configured channel', function (): void {
    $channel = fake()->slug();
    $this->application()
        ->make(Repository::class)
        ->set(sprintf('logging.channels.%s', $channel), [
            'driver' => 'monolog',
            'handler' => TestHandler::class,
            'level' => LogLevel::DEBUG,
        ]);
    $this->setConfiguration('compass.log_channel', $channel);
    $message = fake()->sentence();

    $collectorLogger = $this->application()->make(CollectorLogger::class);
    $collectorLogger->log(LogLevel::DEBUG, $message);

    $logger = Assert::isInstanceOf($this->application()
        ->make(LogManager::class)
        ->channel($channel), Logger::class);
    $monologLogger = Assert::isInstanceOf($logger->getLogger(), MonologLogger::class);
    $testHandler = Assert::isInstanceOf($monologLogger->getHandlers()[0], TestHandler::class);

    expect($testHandler->hasDebug($message))
        ->toBeTrue();
});
