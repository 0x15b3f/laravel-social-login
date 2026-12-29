<?php

namespace SocialLogin\Tests\Feature;

use Illuminate\Http\Request;
use SocialLogin\Http\RouteRegistrar;
use SocialLogin\Tests\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RouteRegistrarTest extends TestCase
{
    private function register(): void
    {
        (new RouteRegistrar($this->router, $this->repository))->web();
        $this->router->getRoutes()->refreshNameLookups();
    }

    /** @return array<int, string> */
    private function uris(): array
    {
        return array_map(fn ($route) => $route->uri(), $this->router->getRoutes()->getRoutes());
    }

    public function test_an_enabled_provider_gets_a_redirect_and_a_callback(): void
    {
        $this->register();

        $this->assertContains('auth/google/redirect', $this->uris());
        $this->assertContains('auth/google/callback', $this->uris());
    }

    public function test_a_disabled_provider_gets_no_routes_at_all(): void
    {
        $this->register();

        foreach ($this->uris() as $uri) {
            $this->assertStringNotContainsString('github', $uri);
            $this->assertStringNotContainsString('facebook', $uri);
        }
    }

    public function test_a_disabled_provider_answers_404(): void
    {
        $this->register();

        $this->expectException(NotFoundHttpException::class);

        $this->router->dispatch(Request::create('/auth/github/redirect', 'GET'));
    }

    public function test_a_form_post_provider_accepts_post_on_the_callback(): void
    {
        $this->register();

        $route = $this->router->getRoutes()->getByName('social-login.apple.callback');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertContains('GET', $route->methods());
    }

    public function test_a_query_provider_does_not_accept_post(): void
    {
        $this->register();

        $route = $this->router->getRoutes()->getByName('social-login.google.callback');

        $this->assertNotContains('POST', $route->methods());
    }

    public function test_routes_carry_the_configured_prefix(): void
    {
        $this->register();

        foreach ($this->uris() as $uri) {
            $this->assertStringStartsWith('auth/', $uri);
        }
    }

    public function test_the_api_registers_one_group_per_enabled_provider(): void
    {
        (new RouteRegistrar($this->router, $this->repository))->api();
        $this->router->getRoutes()->refreshNameLookups();

        $uris = $this->uris();

        $this->assertContains('api/social/providers', $uris);
        $this->assertContains('api/social/google/redirect', $uris);
        $this->assertContains('api/social/google/callback', $uris);
        $this->assertContains('api/social/google/token', $uris);
        $this->assertContains('api/social/apple/token', $uris);

        foreach ($uris as $uri) {
            $this->assertStringNotContainsString('github', $uri);
        }
    }

    public function test_the_profile_route_stays_off_unless_it_is_asked_for(): void
    {
        (new RouteRegistrar($this->router, $this->repository))->api();

        foreach ($this->uris() as $uri) {
            $this->assertStringNotContainsString('/profile', $uri);
        }
    }

    public function test_nothing_is_registered_when_routes_are_turned_off(): void
    {
        $repository = $this->repository('routes-off.json');

        (new RouteRegistrar($this->router, $repository))->web();

        $this->assertSame([], $this->uris());
    }

    public function test_the_api_can_be_turned_off_on_its_own(): void
    {
        $repository = $this->repository('api-off.json');
        $registrar = new RouteRegistrar($this->router, $repository);

        $registrar->web();
        $registrar->api();

        foreach ($this->uris() as $uri) {
            $this->assertStringNotContainsString('api/social', $uri);
        }

        $this->assertContains('auth/google/redirect', $this->uris());
    }
}
