<?php

namespace SocialLogin\Contracts;

use SocialLogin\Data\ProviderConfig;

interface ClaimsValidator
{
    /**
     * @return array<string, mixed> the verified claims
     *
     * @throws \SocialLogin\Exceptions\InvalidIdTokenException
     */
    public function validate(string $jwt, ProviderConfig $config, ?string $nonce = null): array;
}
