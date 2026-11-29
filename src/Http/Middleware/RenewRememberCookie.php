<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Middleware;

use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Factory as AuthenticationFactory;
use Illuminate\Contracts\Cookie\QueueingFactory as CookieJar;
use Illuminate\Http\Request;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Symfony\Component\HttpFoundation\Response;
use Webmozart\Assert\Assert;

use function is_string;

readonly class RenewRememberCookie
{
    public function __construct(
        private AuthenticationFactory $authentication,
        private CookieJar $cookieJar,
        private int $rememberMinutes,
    ) {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $sessionGuard = Assert::isInstanceOf(
            $this->authentication->guard(AuthenticationProvider::GUARD),
            SessionGuard::class,
        );
        $rememberCookieName = $sessionGuard->getRecallerName();
        $rememberCookieValue = $request->cookies->get($rememberCookieName);

        if (is_string($rememberCookieValue)) {
            $this->cookieJar->queue($rememberCookieName, $rememberCookieValue, $this->rememberMinutes);
        }

        return $next($request);
    }
}
