<?php

namespace SocialLogin\Data;

use JsonSerializable;

final class SocialProfile implements JsonSerializable
{
    /**
     * @param array<string, mixed> $raw
     * @param array<string, mixed> $claims
     * @param array<int, string> $missing
     */
    public function __construct(
        public readonly string $provider,
        public readonly string $providerUserId,
        public readonly ?string $name = null,
        public readonly ?string $firstName = null,
        public readonly ?string $lastName = null,
        public readonly ?string $nickname = null,
        public readonly ?string $email = null,
        public readonly bool $emailVerified = false,
        public readonly ?string $avatarUrl = null,
        public readonly ?string $phone = null,
        public readonly bool $phoneVerified = false,
        public readonly ?string $locale = null,
        public readonly ?string $gender = null,
        public readonly ?string $birthdate = null,
        public readonly array $raw = [],
        public readonly array $claims = [],
        public readonly array $missing = [],
    ) {
    }

    public function isComplete(): bool
    {
        return $this->missing === [];
    }

    public function toArray(): array
    {
        return [
            'provider' => $this->provider,
            'provider_user_id' => $this->providerUserId,
            'name' => $this->name,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'nickname' => $this->nickname,
            'email' => $this->email,
            'email_verified' => $this->emailVerified,
            'avatar_url' => $this->avatarUrl,
            'phone' => $this->phone,
            'phone_verified' => $this->phoneVerified,
            'locale' => $this->locale,
            'gender' => $this->gender,
            'birthdate' => $this->birthdate,
            'missing' => $this->missing,
            'raw' => $this->raw,
            'claims' => $this->claims,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
