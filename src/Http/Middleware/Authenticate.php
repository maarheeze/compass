<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Factory as AuthenticationFactory;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Symfony\Component\HttpFoundation\Response;
use Webmozart\Assert\Assert;

use function route;

readonly class Authenticate
{
    public function __construct(
        private AuthenticationFactory $authentication,
        private Redirector $redirector,
    ) {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Assert::isInstanceOf($this->authentication->guard(AuthenticationProvider::GUARD), StatefulGuard::class);
        $user = $guard->user();

        if (!$user instanceof User) {
            return $this->redirector->guest(route(RouteName::LOGIN));
        }

        if ($user->signed_out_at !== null) {
            $guard->logout();

            return $this->redirector->guest(route(RouteName::LOGIN));
        }

        return $next($request);
    }
}
