<?php

namespace SocialLogin\Engine;

use Illuminate\Http\Client\Factory;
use SocialLogin\Contracts\ProfileFetcher;
use SocialLogin\Config\Settings;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Data\SocialTokens;
use SocialLogin\Exceptions\ProviderErrorException;
use SocialLogin\Exceptions\ProviderUnreachableException;

final class HttpProfileFetcher implements ProfileFetcher
{
    public function __construct(private readonly Factory $http)
    {
    }

    public function fetch(ProviderConfig $config, SocialTokens $tokens): array
    {
        $endpoint = $config->endpoint('userinfo_url');

        if ($endpoint === null) {
            return [];
        }

        return $this->fetchJson($config, $tokens, $endpoint);
    }

    public function fetchJson(ProviderConfig $config, SocialTokens $tokens, string $url): array
    {
        try {
            $response = $this->http
                ->withToken($tokens->accessToken)
                ->withHeaders(array_merge(['Accept' => 'application/json'], $config->userinfoHeaders()))
                ->get($url);
        } catch (\Throwable $e) {
            throw ProviderUnreachableException::for($config->key(), $e->getMessage());
        }

        if (! $response->successful()) {
            throw new ProviderErrorException($config->key(), 'profile_request_failed', null, $response->status());
        }

        $payload = $response->json();

        return is_array($payload) ? $payload : [];
    }
}
