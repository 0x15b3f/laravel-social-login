<?php

namespace SocialLogin\Exceptions;

class InvalidStateException extends SocialLoginException
{
    public static function for(string $provider, string $reason): self
    {
        return new self(sprintf('The login state for "%s" was rejected: %s.', $provider, $reason));
    }
}
