<?php

namespace SocialLogin\Engine;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use SocialLogin\Contracts\ClientSecretProvider;
use SocialLogin\Contracts\TokenExchanger;
use SocialLogin\Config\Settings;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Data\SocialTokens;
use SocialLogin\Exceptions\MissingCredentialsException;
use SocialLogin\Exceptions\ProviderErrorException;
use SocialLogin\Exceptions\ProviderUnreachableException;
use SocialLogin\Exceptions\TokenExchangeException;

final class HttpTokenExchanger implements TokenExchanger
{
    public function __construct(
        private readonly Factory $http,
        private readonly ClientSecretProvider $secrets,
    ) {
    }

    public function exchange(ProviderConfig $config, string $code, ?string $verifier = null, ?string $redirectUri = null): SocialTokens
    {
        $body = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri ?? $config->redirectUri(),
        ];

        if ($verifier !== null) {
            $body['code_verifier'] = $verifier;
        }

        return $this->request($config, $body);
    }

    public function refresh(ProviderConfig $config, string $refreshToken): SocialTokens
    {
        return $this->request($config, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);
    }

    private function request(ProviderConfig $config, array $body): SocialTokens
    {
        $endpoint = $config->endpoint('token_url');

        if ($endpoint === null) {
            throw new \RuntimeException(sprintf('Provider "%s" has no token_url.', $config->key()));
        }

        $body = array_merge($body, $this->credentials($config), $config->tokenParams());

        try {
            $response = $this->http
                ->withHeaders(array_merge(['Accept' => 'application/json'], $config->tokenHeaders()))
                ->asForm()
                ->post($endpoint, $body);
        } catch (\Throwable $e) {
            throw ProviderUnreachableException::for($config->key(), $e->getMessage());
        }

        $this->throwIfRefused($config, $response);

        $payload = $this->decode($response);

        if (($payload['access_token'] ?? '') === '') {
            throw TokenExchangeException::for($config->key(), 'the response had no access_token');
        }

        return SocialTokens::fromPayload($payload);
    }

    /** @return array<string, string> */
    private function credentials(ProviderConfig $config): array
    {
        $clientId = $config->clientId();

        if ($clientId === null) {
            throw MissingCredentialsException::for($config->key(), ['client_id']);
        }

        return match ($config->tokenAuth()) {
            'none' => ['client_id' => $clientId],
            'client_secret_basic' => ['client_id' => $clientId],
            default => ['client_id' => $clientId, 'client_secret' => $this->secret($config)],
        };
    }

    private function secret(ProviderConfig $config): string
    {
        $secret = $this->secrets->secret($config);

        if ($secret === null) {
            throw MissingCredentialsException::for($config->key(), ['client_secret']);
        }

        return $secret;
    }

    private function throwIfRefused(ProviderConfig $config, Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $payload = $this->decode($response);

        throw new ProviderErrorException(
            $config->key(),
            (string) ($payload['error'] ?? 'http_' . $response->status()),
            $payload['error_description'] ?? null,
            $response->status(),
        );
    }

    private function decode(Response $response): array
    {
        $payload = $response->json();

        if (is_array($payload)) {
            return $payload;
        }

        parse_str($response->body(), $parsed);

        return is_array($parsed) ? $parsed : [];
    }
}
