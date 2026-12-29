<?php

namespace SocialLogin\Engine;

use SocialLogin\Contracts\ProfileMapper;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Data\SocialProfile;
use SocialLogin\Exceptions\ProfileMappingException;
use SocialLogin\Support\DotPath;

final class DefaultProfileMapper implements ProfileMapper
{
    public function __construct(private readonly array $requiredFields = ['email'])
    {
    }

    public function map(ProviderConfig $config, array $payload, array $claims = [], array $extra = []): SocialProfile
    {
        $map = $config->map();

        $id = DotPath::string($payload, $map['id'] ?? null) ?? DotPath::string($claims, $map['id'] ?? null);

        if ($id === null) {
            throw ProfileMappingException::noId($config->key(), array_keys($payload));
        }

        $email = DotPath::string($payload, $map['email'] ?? null);
        $email ??= DotPath::string($payload, $map['email_fallback_field'] ?? null);
        $email ??= DotPath::string($extra, 'email');
        $email ??= DotPath::string($claims, $map['email'] ?? null);

        $emailVerified = DotPath::bool($payload, $map['email_verified'] ?? null)
            || DotPath::bool($claims, $map['email_verified'] ?? null);

        $phone = null;

        if ($config->supportsPhone()) {
            $phone = DotPath::string($payload, $config->phoneConfig()['field'] ?? null);
            $phone ??= DotPath::string($extra, 'phone');
        }

        return new SocialProfile(
            provider: $config->key(),
            providerUserId: $id,
            name: DotPath::string($payload, $map['name'] ?? null) ?? DotPath::string($extra, 'name'),
            firstName: DotPath::string($payload, $map['first_name'] ?? null) ?? DotPath::string($extra, 'first_name'),
            lastName: DotPath::string($payload, $map['last_name'] ?? null) ?? DotPath::string($extra, 'last_name'),
            nickname: DotPath::string($payload, $map['nickname'] ?? null),
            email: $email,
            emailVerified: $emailVerified,
            avatarUrl: DotPath::string($payload, $map['avatar'] ?? null),
            phone: $phone,
            phoneVerified: $phone !== null && (bool) ($config->phoneConfig()['verified'] ?? false),
            locale: DotPath::string($payload, $map['locale'] ?? null),
            gender: DotPath::string($payload, $map['gender'] ?? null),
            birthdate: DotPath::string($payload, $map['birthdate'] ?? null),
            raw: $payload,
            claims: $claims,
            missing: $this->missing($config, $email, $phone),
        );
    }

    /** @return array<int, string> */
    private function missing(ProviderConfig $config, ?string $email, ?string $phone): array
    {
        $required = $config->requires() ?: $this->requiredFields;
        $missing = [];

        foreach ($required as $field) {
            $value = match ($field) {
                'email' => $email,
                'phone' => $phone,
                default => null,
            };

            if ($value === null) {
                $missing[] = $field;
            }
        }

        return $missing;
    }
}
