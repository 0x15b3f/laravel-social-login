<?php

namespace SocialLogin\Contracts;

use SocialLogin\Data\ProviderConfig;
use SocialLogin\Data\SocialTokens;

interface TokenExchanger
{
    public function exchange(ProviderConfig $config, string $code, ?string $verifier = null, ?string $redirectUri = null): SocialTokens;

    public function refresh(ProviderConfig $config, string $refreshToken): SocialTokens;
}
