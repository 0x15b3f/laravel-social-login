<?php

namespace SocialLogin\Contracts;

use SocialLogin\Data\ProviderConfig;

interface ClientSecretProvider
{
    public function secret(ProviderConfig $config): ?string;
}
