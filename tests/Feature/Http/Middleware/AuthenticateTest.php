<?php

declare(strict_types=1);

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Factory as AuthenticationFactory;
use Illuminate\Contracts\Config\Repository as ConfigurationRepository;
use Illuminate\Log\Logger;
use Illuminate\Log\LogManager;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Monolog\Handler\TestHandler;
use Monolog\Logger as MonologLogger;
use Monolog\LogRecord;
use Psr\Log\LogLevel;
use Webmozart\Assert\Assert;

test('guests are sent to the login page', function (): void {
    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertRedirect(route(RouteName::LOGIN));
});

test('guests leave the default guard of the host alone', function (): void {
    $configuration = $this->application()->make(ConfigurationRepository::class);
    $defaultGuard = $configuration->get('auth.defaults.guard');

    $this->get(route(RouteName::DASHBOARD));

    expect($configuration->get('auth.defaults.guard'))
        ->toBe($defaultGuard);
});

test('signed out users are sent to the login page', function (): void {
    $this->actingAs(User::factory()->signedOut()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertRedirect(route(RouteName::LOGIN));
});

test('signed out users lose their session', function (): void {
    $this->actingAs(User::factory()->signedOut()->create(), AuthenticationProvider::GUARD);

    $this->get(route(RouteName::DASHBOARD));

    $this->assertGuest(AuthenticationProvider::GUARD);
});

test('signed in users pass through', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::DASHBOARD));

    $response->assertOk();
});

test('a refused remember cookie is logged with the user it names', function (): void {
    $channel = fake()->slug();
    $this->application()
        ->make(ConfigurationRepository::class)
        ->set(sprintf('logging.channels.%s', $channel), [
            'driver' => 'monolog',
            'handler' => TestHandler::class,
            'level' => LogLevel::DEBUG,
        ]);
    $this->setConfiguration('compass.log_channel', $channel);
    $user = User::factory()->create();
    $guard = Assert::isInstanceOf($this->application()
        ->make(AuthenticationFactory::class)
        ->guard(AuthenticationProvider::GUARD), SessionGuard::class);
    $rememberCookieValue = sprintf('%s|%s|%s', $user->id->toString(), fake()->sha1(), fake()->sha1());

    $this
        ->withCookie($guard->getRecallerName(), $rememberCookieValue)
        ->get(route(RouteName::DASHBOARD));

    $logger = Assert::isInstanceOf($this->application()
        ->make(LogManager::class)
        ->channel($channel), Logger::class);
    $monologLogger = Assert::isInstanceOf($logger->getLogger(), MonologLogger::class);
    $testHandler = Assert::isInstanceOf($monologLogger->getHandlers()[0], TestHandler::class);
    $hasLoggedRefusedRememberCookieWithUserId = $testHandler->hasInfoThatPasses(
        static function (LogRecord $logRecord) use ($user): bool {
            return $logRecord->message === 'Remember cookie refused'
                && $logRecord->context['user_id'] === $user->id->toString();
        },
    );

    expect($hasLoggedRefusedRememberCookieWithUserId)
        ->toBeTrue();
});
