<?php

namespace SocialLogin\Engine;

use SocialLogin\Contracts\AuthorizationUrlBuilder;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Exceptions\MissingCredentialsException;

final class HttpAuthorizationUrlBuilder implements AuthorizationUrlBuilder
{
    public function build(ProviderConfig $config, string $state, ?string $codeChallenge = null): string
    {
        $endpoint = $config->endpoint('authorize_url');

        if ($endpoint === null) {
            throw new \RuntimeException(sprintf('Provider "%s" has no authorize_url.', $config->key()));
        }

        $clientId = $config->clientId();

        if ($clientId === null) {
            throw MissingCredentialsException::for($config->key(), ['client_id']);
        }

        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $config->redirectUri(),
            'response_type' => 'code',
            'state' => $state,
        ];

        if ($config->scopes() !== []) {
            $params['scope'] = implode(' ', $config->scopes());
        }

        if ($config->responseMode() !== 'query') {
            $params['response_mode'] = $config->responseMode();
        }

        if ($codeChallenge !== null) {
            $params['code_challenge'] = $codeChallenge;
            $params['code_challenge_method'] = 'S256';
        }

        $params = array_merge($params, $config->authorizeParams());

        $query = http_build_query(array_filter($params, fn ($value) => $value !== null && $value !== ''), '', '&', PHP_QUERY_RFC3986);

        return $endpoint . (str_contains($endpoint, '?') ? '&' : '?') . $query;
    }
}
