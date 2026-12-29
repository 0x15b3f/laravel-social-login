<?php

namespace SocialLogin\Exceptions;

class ProviderDisabledException extends SocialLoginException
{
    public static function for(string $provider): self
    {
        return new self(sprintf('Provider "%s" is turned off in the JSON file.', $provider));
    }
}
