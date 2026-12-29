<?php

namespace SocialLogin\Data;

final class StateValue
{
    public function __construct(
        public readonly string $state,
        public readonly ?string $verifier = null,
        public readonly ?string $nonce = null,
        public readonly ?string $intended = null,
        public readonly int $expiresAt = 0,
    ) {
    }

    public function isExpired(): bool
    {
        return $this->expiresAt > 0 && $this->expiresAt <= time();
    }

    public function toArray(): array
    {
        return [
            'state' => $this->state,
            'verifier' => $this->verifier,
            'nonce' => $this->nonce,
            'intended' => $this->intended,
            'expires_at' => $this->expiresAt,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            state: (string) ($data['state'] ?? ''),
            verifier: $data['verifier'] ?? null,
            nonce: $data['nonce'] ?? null,
            intended: $data['intended'] ?? null,
            expiresAt: (int) ($data['expires_at'] ?? 0),
        );
    }
}
