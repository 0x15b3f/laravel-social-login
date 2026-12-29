<?php

namespace SocialLogin\Exceptions;

class UnknownProviderException extends SocialLoginException
{
    public static function for(string $provider, array $known): self
    {
        return new self(sprintf(
            'Provider "%s" is not in the JSON file. Known providers: %s.',
            $provider,
            $known === [] ? '(none)' : implode(', ', $known),
        ));
    }
}
