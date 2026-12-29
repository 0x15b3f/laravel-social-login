<?php

namespace SocialLogin\Data;

use DateTimeImmutable;

final class SocialTokens
{
    /**
     * @param array<int, string> $scopes
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $accessToken,
        public readonly ?string $refreshToken = null,
        public readonly ?string $tokenType = null,
        public readonly ?DateTimeImmutable $expiresAt = null,
        public readonly array $scopes = [],
        public readonly ?string $idToken = null,
        public readonly array $raw = [],
    ) {
    }

    public static function fromPayload(array $payload, ?int $issuedAt = null): self
    {
        $issuedAt ??= time();
        $expiresIn = isset($payload['expires_in']) ? (int) $payload['expires_in'] : null;
        $scopes = $payload['scope'] ?? [];

        return new self(
            accessToken: (string) ($payload['access_token'] ?? ''),
            refreshToken: isset($payload['refresh_token']) ? (string) $payload['refresh_token'] : null,
            tokenType: isset($payload['token_type']) ? (string) $payload['token_type'] : null,
            expiresAt: $expiresIn ? (new DateTimeImmutable())->setTimestamp($issuedAt + $expiresIn) : null,
            scopes: is_array($scopes) ? array_values($scopes) : array_values(array_filter(explode(' ', (string) $scopes))),
            idToken: isset($payload['id_token']) ? (string) $payload['id_token'] : null,
            raw: $payload,
        );
    }

    public function isExpired(): bool
    {
        return $this->expiresAt !== null && $this->expiresAt->getTimestamp() <= time();
    }

    public function toArray(): array
    {
        return [
            'access_token' => $this->accessToken,
            'refresh_token' => $this->refreshToken,
            'token_type' => $this->tokenType,
            'expires_at' => $this->expiresAt?->format(DATE_ATOM),
            'scopes' => $this->scopes,
            'id_token' => $this->idToken,
        ];
    }
}
