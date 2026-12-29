<?php

namespace SocialLogin\Contracts;

use SocialLogin\Data\ProviderConfig;

interface AuthorizationUrlBuilder
{
    public function build(ProviderConfig $config, string $state, ?string $codeChallenge = null): string;
}
