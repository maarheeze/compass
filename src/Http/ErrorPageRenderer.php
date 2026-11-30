<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

use function sprintf;
use function trim;

readonly class ErrorPageRenderer
{
    private const int SESSION_EXPIRED = 419;

    public function __construct(
        private ConfigurationRepository $configuration,
        private ResponseFactory $responseFactory,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function response(Throwable $throwable, Request $request): ?Response
    {
        if (!$this->isCompassRequest($request) || $request->expectsJson()) {
            return null;
        }

        $statusCode = $this->statusCode($throwable);

        if ($statusCode === null) {
            return null;
        }

        $errorKey = $this->errorKey($statusCode);
        $headers = $throwable instanceof HttpExceptionInterface ? $throwable->getHeaders() : [];

        return $this->responseFactory->view('compass::errors.show', [
            'dashboardUrl' => $this->urlGenerator->route(RouteName::DASHBOARD->value),
            'explanation' => $this->translator->get(sprintf('compass::error.%s.explanation', $errorKey)),
            'heading' => $this->translator->get(sprintf('compass::error.%s.heading', $errorKey)),
            'statusCode' => $statusCode,
        ], $statusCode, $headers);
    }

    private function errorKey(int $statusCode): string
    {
        return match ($statusCode) {
            Response::HTTP_NOT_FOUND => 'not_found',
            self::SESSION_EXPIRED => 'session_expired',
            default => 'failed',
        };
    }

    private function isCompassRequest(Request $request): bool
    {
        if ($request->route() !== null) {
            return $request->routeIs('compass.*');
        }

        $compassPath = trim($this->configuration->string('compass.path'), '/');

        if ($compassPath === '') {
            return true;
        }

        return $request->is($compassPath, sprintf('%s/*', $compassPath));
    }

    private function statusCode(Throwable $throwable): ?int
    {
        return match (true) {
            $throwable instanceof HttpExceptionInterface => $throwable->getStatusCode(),
            $throwable instanceof AuthenticationException,
            $throwable instanceof HttpResponseException,
            $throwable instanceof ValidationException,
            $this->configuration->boolean('app.debug') => null,
            default => Response::HTTP_INTERNAL_SERVER_ERROR,
        };
    }
}
