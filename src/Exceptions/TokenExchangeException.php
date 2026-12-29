<?php

namespace SocialLogin\Exceptions;

class TokenExchangeException extends SocialLoginException
{
    public static function for(string $provider, string $reason): self
    {
        return new self(sprintf('No usable access token from "%s": %s.', $provider, $reason));
    }
}
