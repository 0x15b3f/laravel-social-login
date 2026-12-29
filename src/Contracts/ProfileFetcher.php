<?php

namespace SocialLogin\Contracts;

use SocialLogin\Data\ProviderConfig;
use SocialLogin\Data\SocialTokens;

interface ProfileFetcher
{
    /** @return array<string, mixed> the provider payload, untouched */
    public function fetch(ProviderConfig $config, SocialTokens $tokens): array;

    /** @return array<string, mixed> any other JSON endpoint the provider needs */
    public function fetchJson(ProviderConfig $config, SocialTokens $tokens, string $url): array;
}
