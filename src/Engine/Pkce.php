<?php

namespace SocialLogin\Engine;

final class Pkce
{
    private function __construct(
        public readonly string $verifier,
        public readonly string $challenge,
        public readonly string $method = 'S256',
    ) {
    }

    public static function generate(): self
    {
        $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');

        return self::fromVerifier($verifier);
    }

    public static function fromVerifier(string $verifier): self
    {
        return new self($verifier, self::challenge($verifier));
    }

    public static function challenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }
}
