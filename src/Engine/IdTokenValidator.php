<?php

namespace SocialLogin\Engine;

use SocialLogin\Contracts\ClaimsValidator;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Exceptions\InvalidIdTokenException;

final class IdTokenValidator implements ClaimsValidator
{
    private const ALGORITHMS = [
        'RS256' => OPENSSL_ALGO_SHA256,
        'RS384' => OPENSSL_ALGO_SHA384,
        'RS512' => OPENSSL_ALGO_SHA512,
    ];

    public function __construct(
        private readonly JwksKeySet $keys,
        private readonly int $leeway = 60,
    ) {
    }

    public function validate(string $jwt, ProviderConfig $config, ?string $nonce = null): array
    {
        [$header, $claims, $signature] = $this->split($jwt);

        $algorithm = (string) ($header['alg'] ?? '');

        if (! isset(self::ALGORITHMS[$algorithm])) {
            throw InvalidIdTokenException::because('alg ' . $algorithm . ' is not accepted');
        }

        $jwksUri = $config->endpoint('jwks_uri');

        if ($jwksUri === null) {
            throw InvalidIdTokenException::because('the provider has no jwks_uri to check the signature against');
        }

        $kid = (string) ($header['kid'] ?? '');
        $signed = $this->segments($jwt)[0] . '.' . $this->segments($jwt)[1];

        $verified = openssl_verify(
            $signed,
            $signature,
            $this->keys->key($jwksUri, $kid),
            self::ALGORITHMS[$algorithm],
        );

        if ($verified !== 1) {
            throw InvalidIdTokenException::because('the signature does not match');
        }

        $this->checkIssuer($claims, $config);
        $this->checkAudience($claims, $config);
        $this->checkTimes($claims);
        $this->checkNonce($claims, $nonce);

        return $claims;
    }

    /** @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: string} */
    private function split(string $jwt): array
    {
        $parts = $this->segments($jwt);

        if (count($parts) !== 3) {
            throw InvalidIdTokenException::because('it is not a three part JWT');
        }

        $header = json_decode(JwksKeySet::base64UrlDecode($parts[0]), true);
        $claims = json_decode(JwksKeySet::base64UrlDecode($parts[1]), true);

        if (! is_array($header) || ! is_array($claims)) {
            throw InvalidIdTokenException::because('its header or payload is not JSON');
        }

        return [$header, $claims, JwksKeySet::base64UrlDecode($parts[2])];
    }

    /** @return array<int, string> */
    private function segments(string $jwt): array
    {
        return explode('.', $jwt);
    }

    private function checkIssuer(array $claims, ProviderConfig $config): void
    {
        $issuer = $config->endpoint('issuer');

        if ($issuer === null) {
            return;
        }

        // Microsoft issues the token from the resolved tenant, never from
        // "common", so the tenant segment is filled in before comparing.
        $expected = str_replace('{tenantid}', (string) ($claims['tid'] ?? ''), $issuer);

        if (str_contains($expected, '/common/') && isset($claims['tid'])) {
            $expected = str_replace('/common/', '/' . $claims['tid'] . '/', $expected);
        }

        if (($claims['iss'] ?? null) !== $expected) {
            throw InvalidIdTokenException::because('iss is ' . ($claims['iss'] ?? 'missing'));
        }
    }

    private function checkAudience(array $claims, ProviderConfig $config): void
    {
        $audience = $claims['aud'] ?? null;
        $audiences = is_array($audience) ? $audience : [$audience];

        if (! in_array($config->clientId(), $audiences, true)) {
            throw InvalidIdTokenException::because('aud does not include the client id');
        }
    }

    private function checkTimes(array $claims): void
    {
        $now = time();

        if (isset($claims['exp']) && (int) $claims['exp'] + $this->leeway < $now) {
            throw InvalidIdTokenException::because('it has expired');
        }

        if (isset($claims['iat']) && (int) $claims['iat'] - $this->leeway > $now) {
            throw InvalidIdTokenException::because('iat is in the future');
        }
    }

    private function checkNonce(array $claims, ?string $nonce): void
    {
        if ($nonce === null) {
            return;
        }

        if (($claims['nonce'] ?? null) !== $nonce) {
            throw InvalidIdTokenException::because('the nonce does not match the one sent');
        }
    }
}
