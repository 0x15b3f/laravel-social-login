<?php

namespace SocialLogin\Http\Controllers;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SocialLogin\Contracts\StateStore;
use SocialLogin\Data\StateValue;
use SocialLogin\Engine\Pkce;
use SocialLogin\Exceptions\InvalidIdTokenException;
use SocialLogin\Exceptions\InvalidStateException;
use SocialLogin\Exceptions\ProfileMappingException;
use SocialLogin\Exceptions\ProviderErrorException;
use SocialLogin\Exceptions\ProviderUnreachableException;
use SocialLogin\SocialLoginManager;
use SocialLogin\Data\SocialResult;
use Throwable;

final class ApiController
{
    public function __construct(
        private readonly SocialLoginManager $socialLogin,
        private readonly StateStore $states,
        private readonly ResponseFactory $responses,
        private readonly UrlGenerator $urls,
    ) {
    }

    public function providers(): JsonResponse
    {
        $providers = [];

        foreach ($this->socialLogin->providers() as $key) {
            $provider = $this->socialLogin->provider($key);

            $providers[] = [
                'key' => $key,
                'label' => $provider->config()->label(),
                'redirect_url' => $this->urls->route('social-login.api.' . $key . '.redirect'),
                'callback_method' => $provider->capabilities()->formPost ? 'POST' : 'GET',
                'capabilities' => $provider->capabilities()->toArray(),
            ];
        }

        return $this->responses->json(['data' => $providers]);
    }

    public function redirect(Request $request, string $provider): JsonResponse
    {
        $intended = $request->query('intended');
        $url = $this->socialLogin->redirectUrl($provider, is_string($intended) ? $intended : null);

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return $this->responses->json([
            'data' => [
                'authorize_url' => $url,
                'state' => $query['state'] ?? null,
                'callback_method' => $this->socialLogin->provider($provider)->capabilities()->formPost ? 'POST' : 'GET',
            ],
        ]);
    }

    public function callback(Request $request, string $provider): JsonResponse
    {
        return $this->respond(fn () => $this->socialLogin->callback($provider, $request), $provider);
    }

    /** Native apps run the authorization themselves and post the code here. */
    public function token(Request $request, string $provider): JsonResponse
    {
        $code = (string) $request->input('code', '');
        $verifier = $request->input('code_verifier');

        if ($code === '') {
            return $this->error('missing_code', 'The request has no code.', $provider, 422);
        }

        if ($this->socialLogin->provider($provider)->config()->usesPkce() && ! is_string($verifier)) {
            return $this->error('missing_verifier', 'This provider requires a PKCE code_verifier.', $provider, 422);
        }

        return $this->respond(function () use ($provider, $code, $verifier, $request) {
            $driver = $this->socialLogin->provider($provider);
            $redirectUri = $request->input('redirect_uri');
            $tokens = $driver->exchange($code, is_string($verifier) ? $verifier : null, is_string($redirectUri) ? $redirectUri : null);
            $profile = $driver->profile($tokens);

            return new SocialResult($profile, $tokens);
        }, $provider);
    }

    public function refresh(Request $request, string $provider): JsonResponse
    {
        $refreshToken = $request->input('refresh_token');

        if (! is_string($refreshToken) || $refreshToken === '') {
            return $this->error('missing_refresh_token', 'The request has no refresh_token.', $provider, 422);
        }

        return $this->respond(function () use ($provider, $refreshToken) {
            $tokens = $this->socialLogin->refresh($provider, $refreshToken);

            return new SocialResult(
                $this->socialLogin->provider($provider)->profile($tokens),
                $tokens,
            );
        }, $provider);
    }

    public function profile(Request $request, string $provider): JsonResponse
    {
        $header = (string) $request->header('Authorization', '');

        if (! str_starts_with($header, 'Bearer ')) {
            return $this->error('missing_token', 'Send the provider access token as a Bearer token.', $provider, 422);
        }

        return $this->respond(function () use ($provider, $header) {
            $tokens = new \SocialLogin\Data\SocialTokens(accessToken: substr($header, 7));

            return new SocialResult($this->socialLogin->provider($provider)->profile($tokens), $tokens);
        }, $provider);
    }

    private function respond(callable $work, string $provider): JsonResponse
    {
        try {
            return $this->responses->json(['data' => $work()->toArray()]);
        } catch (Throwable $e) {
            return $this->error($this->code($e), $e->getMessage(), $provider, $this->status($e));
        }
    }

    private function code(Throwable $e): string
    {
        return match (true) {
            $e instanceof InvalidStateException => 'invalid_state',
            $e instanceof InvalidIdTokenException => 'invalid_id_token',
            $e instanceof ProviderErrorException => 'provider_rejected',
            $e instanceof ProviderUnreachableException => 'provider_unreachable',
            $e instanceof ProfileMappingException => 'mapping_failed',
            default => 'login_failed',
        };
    }

    private function status(Throwable $e): int
    {
        return match (true) {
            $e instanceof InvalidStateException => 400,
            $e instanceof InvalidIdTokenException => 401,
            $e instanceof ProviderErrorException => 401,
            $e instanceof ProviderUnreachableException => 502,
            $e instanceof ProfileMappingException => 500,
            default => 500,
        };
    }

    private function error(string $code, string $message, string $provider, int $status): JsonResponse
    {
        return $this->responses->json([
            'error' => [
                'code' => $code,
                'message' => $message,
                'provider' => $provider,
            ],
        ], $status);
    }
}
