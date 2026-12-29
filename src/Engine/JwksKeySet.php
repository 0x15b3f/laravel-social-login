<?php

namespace SocialLogin\Engine;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory;
use SocialLogin\Exceptions\InvalidIdTokenException;

final class JwksKeySet
{
    public function __construct(
        private readonly Factory $http,
        private readonly ?Cache $cache = null,
    ) {
    }

    public function key(string $jwksUri, string $kid, bool $refresh = false): string
    {
        $keys = $refresh ? $this->download($jwksUri) : $this->cached($jwksUri);

        if (isset($keys[$kid])) {
            return $keys[$kid];
        }

        // Providers rotate keys without warning, so one refetch on an unknown
        // kid is expected. A second miss is a real failure.
        if (! $refresh) {
            $keys = $this->download($jwksUri);
        }

        return $keys[$kid] ?? throw InvalidIdTokenException::because('the signing key ' . $kid . ' is not in the JWKS');
    }

    /** @return array<string, string> kid => PEM */
    private function cached(string $jwksUri): array
    {
        if ($this->cache === null) {
            return $this->download($jwksUri);
        }

        return $this->cache->remember($this->cacheKey($jwksUri), 86400, fn () => $this->download($jwksUri));
    }

    /** @return array<string, string> */
    private function download(string $jwksUri): array
    {
        $payload = $this->http->get($jwksUri)->json();
        $keys = [];

        foreach ((array) ($payload['keys'] ?? []) as $jwk) {
            if (($jwk['kty'] ?? null) !== 'RSA' || ! isset($jwk['kid'], $jwk['n'], $jwk['e'])) {
                continue;
            }

            $keys[(string) $jwk['kid']] = self::rsaPem((string) $jwk['n'], (string) $jwk['e']);
        }

        if ($keys === []) {
            throw InvalidIdTokenException::because('the JWKS at ' . $jwksUri . ' holds no RSA keys');
        }

        if ($this->cache !== null) {
            $this->cache->put($this->cacheKey($jwksUri), $keys, 86400);
        }

        return $keys;
    }

    private function cacheKey(string $jwksUri): string
    {
        return 'social-login:jwks:' . sha1($jwksUri);
    }

    public static function rsaPem(string $modulus, string $exponent): string
    {
        $n = self::base64UrlDecode($modulus);
        $e = self::base64UrlDecode($exponent);

        $rsaPublicKey = self::sequence(self::integer($n) . self::integer($e));
        $algorithm = self::sequence("\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00");
        $subjectPublicKeyInfo = self::sequence($algorithm . "\x03" . self::length(strlen($rsaPublicKey) + 1) . "\x00" . $rsaPublicKey);

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($subjectPublicKeyInfo), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    public static function base64UrlDecode(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
    }

    public static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function integer(string $bytes): string
    {
        if ($bytes === '' || ord($bytes[0]) > 0x7f) {
            $bytes = "\x00" . $bytes;
        }

        return "\x02" . self::length(strlen($bytes)) . $bytes;
    }

    private static function sequence(string $bytes): string
    {
        return "\x30" . self::length(strlen($bytes)) . $bytes;
    }

    private static function length(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($bytes)) . $bytes;
    }
}
