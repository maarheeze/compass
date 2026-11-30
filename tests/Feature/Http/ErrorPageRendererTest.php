<?php

declare(strict_types=1);

use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Testing\TestResponse;
use Maarheeze\Compass\Http\ErrorPageRenderer;
use Maarheeze\Compass\Http\RouteName;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Webmozart\Assert\Assert;

test('response is the not found page for a compass route', function (): void {
    $notFoundHeading = $this->application()
        ->make(Translator::class)
        ->get('compass::error.not_found.heading');
    $request = Request::create(sprintf('/%s', fake()->slug()));
    $route = $this->application()
        ->make(Router::class)
        ->getRoutes()
        ->getByName(RouteName::DASHBOARD->value);
    $request->setRouteResolver(static function () use ($route): ?Route {
        return $route;
    });

    $errorPageRenderer = $this->application()->make(ErrorPageRenderer::class);
    $response = $errorPageRenderer->response(new NotFoundHttpException(), $request);

    TestResponse::fromBaseResponse(Assert::isInstanceOf($response, Response::class))
        ->assertNotFound()
        ->assertViewIs('compass::errors.show')
        ->assertViewHas('heading', $notFoundHeading);
});

test('response is the session expired page for an expired session', function (): void {
    $sessionExpiredHeading = $this->application()
        ->make(Translator::class)
        ->get('compass::error.session_expired.heading');
    $request = Request::create(sprintf('/%s', fake()->slug()), 'POST');
    $route = $this->application()
        ->make(Router::class)
        ->getRoutes()
        ->getByName(RouteName::ALERT_ASSIGN->value);
    $request->setRouteResolver(static function () use ($route): ?Route {
        return $route;
    });

    $errorPageRenderer = $this->application()->make(ErrorPageRenderer::class);
    $response = $errorPageRenderer->response(new HttpException(419), $request);

    TestResponse::fromBaseResponse(Assert::isInstanceOf($response, Response::class))
        ->assertStatus(419)
        ->assertViewHas('heading', $sessionExpiredHeading);
});

test('response is the failed page for a server error outside debug mode', function (): void {
    $failedHeading = $this->application()
        ->make(Translator::class)
        ->get('compass::error.failed.heading');
    $this->setConfiguration('app.debug', false);
    $request = Request::create(sprintf('/%s', fake()->slug()));
    $route = $this->application()
        ->make(Router::class)
        ->getRoutes()
        ->getByName(RouteName::DASHBOARD->value);
    $request->setRouteResolver(static function () use ($route): ?Route {
        return $route;
    });

    $errorPageRenderer = $this->application()->make(ErrorPageRenderer::class);
    $response = $errorPageRenderer->response(new RuntimeException(fake()->sentence()), $request);

    TestResponse::fromBaseResponse(Assert::isInstanceOf($response, Response::class))
        ->assertInternalServerError()
        ->assertViewHas('heading', $failedHeading);
});

test('response leaves a server error in debug mode to the debug page', function (): void {
    $this->setConfiguration('app.debug', true);
    $request = Request::create(sprintf('/%s', fake()->slug()));
    $route = $this->application()
        ->make(Router::class)
        ->getRoutes()
        ->getByName(RouteName::DASHBOARD->value);
    $request->setRouteResolver(static function () use ($route): ?Route {
        return $route;
    });

    $errorPageRenderer = $this->application()->make(ErrorPageRenderer::class);
    $response = $errorPageRenderer->response(new RuntimeException(fake()->sentence()), $request);

    expect($response)
        ->toBeNull();
});

test('response leaves an unauthenticated request to its redirect', function (): void {
    $request = Request::create(sprintf('/%s', fake()->slug()));
    $route = $this->application()
        ->make(Router::class)
        ->getRoutes()
        ->getByName(RouteName::DASHBOARD->value);
    $request->setRouteResolver(static function () use ($route): ?Route {
        return $route;
    });

    $errorPageRenderer = $this->application()->make(ErrorPageRenderer::class);
    $response = $errorPageRenderer->response(new AuthenticationException(), $request);

    expect($response)
        ->toBeNull();
});

test('response leaves a request that expects json to the json error', function (): void {
    $request = Request::create(sprintf('/%s', fake()->slug()), 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
    $route = $this->application()
        ->make(Router::class)
        ->getRoutes()
        ->getByName(RouteName::DASHBOARD->value);
    $request->setRouteResolver(static function () use ($route): ?Route {
        return $route;
    });

    $errorPageRenderer = $this->application()->make(ErrorPageRenderer::class);
    $response = $errorPageRenderer->response(new NotFoundHttpException(), $request);

    expect($response)
        ->toBeNull();
});

test('response leaves a route of the host to the host', function (): void {
    $request = Request::create(sprintf('/%s', fake()->slug()));
    $route = $this->application()
        ->make(Router::class)
        ->get(sprintf('/%s', fake()->slug()), static function (): string {
            return fake()->word();
        })
        ->name(fake()->slug());
    $request->setRouteResolver(static function () use ($route): Route {
        return $route;
    });

    $errorPageRenderer = $this->application()->make(ErrorPageRenderer::class);
    $response = $errorPageRenderer->response(new NotFoundHttpException(), $request);

    expect($response)
        ->toBeNull();
});

test('response is the not found page for an unknown url under the compass path', function (): void {
    $compassPath = fake()->slug();
    $this->setConfiguration('compass.path', sprintf('/%s', $compassPath));
    $request = Request::create(sprintf('/%s/%s', $compassPath, fake()->slug()));

    $errorPageRenderer = $this->application()->make(ErrorPageRenderer::class);
    $response = $errorPageRenderer->response(new NotFoundHttpException(), $request);

    TestResponse::fromBaseResponse(Assert::isInstanceOf($response, Response::class))
        ->assertNotFound()
        ->assertViewIs('compass::errors.show');
});

test('response is the not found page for any unknown url when compass is at the root path', function (): void {
    $this->setConfiguration('compass.path', '/');
    $request = Request::create(sprintf('/%s/%s', fake()->slug(), fake()->slug()));

    $errorPageRenderer = $this->application()->make(ErrorPageRenderer::class);
    $response = $errorPageRenderer->response(new NotFoundHttpException(), $request);

    TestResponse::fromBaseResponse(Assert::isInstanceOf($response, Response::class))
        ->assertNotFound()
        ->assertViewIs('compass::errors.show');
});

test('response leaves an unknown url outside the compass path to the host', function (): void {
    $this->setConfiguration('compass.path', sprintf('/%s', fake()->unique()->slug()));
    $request = Request::create(sprintf('/%s/%s', fake()->unique()->slug(), fake()->slug()));

    $errorPageRenderer = $this->application()->make(ErrorPageRenderer::class);
    $response = $errorPageRenderer->response(new NotFoundHttpException(), $request);

    expect($response)
        ->toBeNull();
});
