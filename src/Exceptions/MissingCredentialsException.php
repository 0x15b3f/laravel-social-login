<?php

namespace SocialLogin\Exceptions;

class MissingCredentialsException extends SocialLoginException
{
    public static function for(string $provider, array $keys): self
    {
        return new self(sprintf(
            'Provider "%s" is enabled but %s is empty. Set the environment variable it points to.',
            $provider,
            implode(' and ', $keys),
        ));
    }
}
