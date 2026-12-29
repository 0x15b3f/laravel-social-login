<?php

namespace SocialLogin\Exceptions;

class ProviderUnreachableException extends SocialLoginException
{
    public static function for(string $provider, string $reason): self
    {
        return new self(sprintf('Could not reach %s: %s.', $provider, $reason));
    }
}
