<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Uuid\Uuid;

test('exception handler shows an error under compass routes as a compass error page', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ALERT, Uuid::generate()->toString()));

    $response
        ->assertNotFound()
        ->assertViewIs('compass::errors.show');
});
