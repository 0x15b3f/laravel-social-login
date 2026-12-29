<?php

namespace SocialLogin\Contracts;

use SocialLogin\Data\ProviderCapabilities;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Data\SocialProfile;
use SocialLogin\Data\SocialTokens;

interface Provider
{
    public function key(): string;

    public function config(): ProviderConfig;

    public function callbackUrl(): string;

    public function authorizeUrl(string $state, ?string $verifier = null): string;

    public function exchange(string $code, ?string $verifier = null, ?string $redirectUri = null): SocialTokens;

    /** @param array<string, mixed> $extra */
    public function profile(SocialTokens $tokens, array $extra = []): SocialProfile;

    public function refresh(string $refreshToken): SocialTokens;

    public function capabilities(): ProviderCapabilities;
}
