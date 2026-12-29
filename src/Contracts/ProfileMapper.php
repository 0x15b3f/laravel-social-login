<?php

namespace SocialLogin\Contracts;

use SocialLogin\Data\ProviderConfig;
use SocialLogin\Data\SocialProfile;

interface ProfileMapper
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $claims
     * @param array<string, mixed> $extra
     */
    public function map(ProviderConfig $config, array $payload, array $claims = [], array $extra = []): SocialProfile;
}
