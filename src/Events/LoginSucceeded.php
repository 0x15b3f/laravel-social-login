<?php

namespace SocialLogin\Events;

use SocialLogin\Data\SocialProfile;
use SocialLogin\Data\SocialTokens;

final class LoginSucceeded
{
    public function __construct(
        public readonly string $provider,
        public readonly SocialProfile $profile,
        public readonly SocialTokens $tokens,
    ) {
    }
}
