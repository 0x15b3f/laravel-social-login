<?php

namespace SocialLogin\Tests\Feature;

use Illuminate\Http\Request;
use SocialLogin\Exceptions\ProviderDisabledException;
use SocialLogin\Http\Controllers\ApiController;
use SocialLogin\Http\RouteRegistrar;
use SocialLogin\Tests\TestCase;

class ApiControllerTest extends TestCase
{
    private function registerApi(): void
    {
        (new RouteRegistrar($this->router, $this->repository))->api();
        $this->router->getRoutes()->refreshNameLookups();
    }

    private function controller(): ApiController
    {
        return new ApiController(
            $this->manager(),
            $this->states,
            $this->app->make('Illuminate\Contracts\Routing\ResponseFactory'),
            $this->app->make('url'),
        );
    }

    private function json($response): array
    {
        return json_decode($response->getContent(), true);
    }

    public function test_the_provider_list_holds_the_enabled_providers_only(): void
    {
        $this->registerApi();

        $data = $this->json($this->controller()->providers())['data'];

        $keys = array_column($data, 'key');

        $this->assertContains('google', $keys);
        $this->assertContains('spotify', $keys);
        $this->assertContains('apple', $keys);
        $this->assertNotContains('github', $keys);
        $this->assertNotContains('facebook', $keys);
    }

    public function test_each_entry_carries_its_redirect_url_and_capabilities(): void
    {
        $this->registerApi();

        $data = $this->json($this->controller()->providers())['data'];
        $google = $data[array_search('google', array_column($data, 'key'), true)];

        $this->assertSame('/api/social/google/redirect', parse_url($google['redirect_url'], PHP_URL_PATH));
        $this->assertSame('GET', $google['callback_method']);
        $this->assertFalse($google['capabilities']['phone']);
    }

    public function test_a_form_post_provider_reports_post_as_its_callback_method(): void
    {
        $this->registerApi();

        $data = $this->json($this->controller()->providers())['data'];
        $apple = $data[array_search('apple', array_column($data, 'key'), true)];

        $this->assertSame('POST', $apple['callback_method']);
    }

    public function test_the_redirect_endpoint_returns_an_authorize_url_and_a_state(): void
    {
        $this->registerApi();

        $response = $this->controller()->redirect(Request::create('/api/social/google/redirect', 'GET'), 'google');
        $data = $this->json($response)['data'];

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth', $data['authorize_url']);
        $this->assertSame('GET', $data['callback_method']);
        $this->assertSame(40, strlen($data['state']));
        $this->assertSame($data['state'], $this->states->states['google']->state);
    }

    public function test_a_callback_without_a_state_is_rejected(): void
    {
        $response = $this->controller()->callback(Request::create('/api/social/google/callback', 'POST', ['code' => 'abc']), 'google');
        $body = $this->json($response);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('invalid_state', $body['error']['code']);
        $this->assertSame('google', $body['error']['provider']);
    }

    public function test_a_token_request_without_a_code_is_rejected(): void
    {
        $response = $this->controller()->token(Request::create('/api/social/google/token', 'POST', []), 'google');

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('missing_code', $this->json($response)['error']['code']);
    }

    public function test_a_disabled_provider_is_refused_by_the_manager(): void
    {
        $this->expectException(ProviderDisabledException::class);

        $this->manager()->provider('github');
    }

    public function test_the_token_endpoint_returns_the_seventeen_field_profile(): void
    {
        $this->http->fake([
            'https://oauth2.googleapis.com/token' => $this->http->response(['access_token' => 'token-1', 'token_type' => 'Bearer', 'expires_in' => 3600]),
            'https://openidconnect.googleapis.com/v1/userinfo*' => $this->http->response([
                'sub' => '1234567890',
                'email' => 'ismail@example.com',
                'email_verified' => true,
                'name' => 'Ismail Mohamed',
                'picture' => 'https://cdn/a.png',
                'locale' => 'ar-EG',
            ]),
        ]);

        $response = $this->controller()->token(
            Request::create('/api/social/google/token', 'POST', ['code' => 'code-1', 'redirect_uri' => 'https://app.test/auth/google/callback']),
            'google',
        );

        $body = $this->json($response);
        $profile = $body['data']['profile'];

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([
            'provider', 'provider_user_id', 'name', 'first_name', 'last_name', 'nickname',
            'email', 'email_verified', 'avatar_url', 'phone', 'phone_verified', 'locale',
            'gender', 'birthdate', 'missing', 'raw', 'claims',
        ], array_keys($profile));

        $this->assertSame('google', $profile['provider']);
        $this->assertSame('1234567890', $profile['provider_user_id']);
        $this->assertTrue($profile['email_verified']);
        $this->assertNull($profile['phone']);
        $this->assertTrue($body['data']['is_complete']);
        $this->assertSame('token-1', $body['data']['tokens']['access_token']);
    }

    public function test_a_provider_that_refuses_the_code_becomes_a_401(): void
    {
        $this->http->fake([
            'https://oauth2.googleapis.com/token' => $this->http->response(['error' => 'invalid_grant', 'error_description' => 'Bad Request'], 400),
        ]);

        $response = $this->controller()->token(Request::create('/api/social/google/token', 'POST', ['code' => 'expired']), 'google');
        $body = $this->json($response);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('provider_rejected', $body['error']['code']);
        $this->assertStringContainsString('invalid_grant', $body['error']['message']);
    }
}
