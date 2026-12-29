<?php

namespace SocialLogin\Engine;

use SocialLogin\Contracts\ClientSecretProvider;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Exceptions\MissingCredentialsException;

/**
 * Apple does not issue a client secret. It expects a short lived ES256 JWT
 * signed with the .p8 key from the developer account, so it is built here and
 * reused for the rest of the request.
 */
final class AppleClientSecret implements ClientSecretProvider
{
    private const AUDIENCE = 'https://appleid.apple.com';

    private array $cache = [];

    public function secret(ProviderConfig $config): ?string
    {
        $settings = $config->clientSecretJwt();

        if ($settings === null) {
            return $config->clientSecret();
        }

        $key = implode('|', [
            $settings['key_path'] ?? '',
            $settings['key_id'] ?? '',
            $settings['team_id'] ?? '',
            $settings['ttl'] ?? 3600,
        ]);

        return $this->cache[$key] ??= $this->build($config, $settings);
    }

    private function build(ProviderConfig $config, array $settings): string
    {
        $path = $settings['key_path'] ?? null;

        if (! is_string($path) || ! is_file($path)) {
            throw MissingCredentialsException::for($config->key(), ['client_secret_jwt.key_path']);
        }

        $ttl = (int) ($settings['ttl'] ?? 3600);
        $now = time();

        $header = ['alg' => 'ES256', 'kid' => (string) ($settings['key_id'] ?? ''), 'typ' => 'JWT'];
        $claims = [
            'iss' => (string) ($settings['team_id'] ?? ''),
            'iat' => $now,
            'exp' => $now + $ttl,
            'aud' => (string) ($settings['audience'] ?? self::AUDIENCE),
            'sub' => (string) $config->clientId(),
        ];

        $input = JwksKeySet::base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES))
            . '.'
            . JwksKeySet::base64UrlEncode(json_encode($claims, JSON_UNESCAPED_SLASHES));

        $privateKey = openssl_pkey_get_private((string) file_get_contents($path));

        if ($privateKey === false || ! openssl_sign($input, $der, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw MissingCredentialsException::for($config->key(), ['client_secret_jwt.key_path']);
        }

        return $input . '.' . JwksKeySet::base64UrlEncode(self::toRawSignature($der));
    }

    /** openssl hands back a DER sequence; JWT wants R and S padded to 32 bytes. */
    private static function toRawSignature(string $der): string
    {
        $offset = 1;
        self::readLength($der, $offset);

        $offset++;
        $rLength = self::readLength($der, $offset);
        $r = substr($der, $offset, $rLength);
        $offset += $rLength;

        $offset++;
        $sLength = self::readLength($der, $offset);
        $s = substr($der, $offset, $sLength);

        return str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT)
            . str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
    }

    private static function readLength(string $der, int &$offset): int
    {
        $first = ord($der[$offset++]);

        if ($first < 0x80) {
            return $first;
        }

        $bytes = $first & 0x7f;
        $length = 0;

        for ($i = 0; $i < $bytes; $i++) {
            $length = ($length << 8) | ord($der[$offset++]);
        }

        return $length;
    }
}
