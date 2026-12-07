<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Middleware;

use Closure;
use Illuminate\Auth\Recaller;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Factory as AuthenticationFactory;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Symfony\Component\HttpFoundation\Response;
use Webmozart\Assert\Assert;

use function is_string;
use function route;

readonly class Authenticate
{
    public function __construct(
        private AuthenticationFactory $authentication,
        private CollectorLogger $collectorLogger,
        private Redirector $redirector,
    ) {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Assert::isInstanceOf($this->authentication->guard(AuthenticationProvider::GUARD), SessionGuard::class);
        $user = $guard->user();

        if (!$user instanceof User) {
            $this->logRefusedRememberCookie($request, $guard);

            return $this->redirector->guest(route(RouteName::LOGIN));
        }

        if ($user->signed_out_at !== null) {
            $guard->logout();
            $this->collectorLogger->info('Request refused, user was signed out', ['user' => $user->nickname]);

            return $this->redirector->guest(route(RouteName::LOGIN));
        }

        if ($guard->viaRemember()) {
            $this->collectorLogger->info('Sign-in restored from the remember cookie', ['user' => $user->nickname]);
        }

        return $next($request);
    }

    private function logRefusedRememberCookie(Request $request, SessionGuard $guard): void
    {
        $rememberCookieValue = $request->cookies->get($guard->getRecallerName());

        if (!is_string($rememberCookieValue)) {
            return;
        }

        $this->collectorLogger->info('Remember cookie refused', ['user_id' => new Recaller($rememberCookieValue)->id()]);
    }
}
