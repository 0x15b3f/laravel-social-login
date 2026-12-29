<?php

namespace SocialLogin\Exceptions;

class ProfileMappingException extends SocialLoginException
{
    public static function noId(string $provider, array $keys): self
    {
        return new self(sprintf(
            'The %s payload has no value for the mapped id. Payload keys: %s.',
            $provider,
            implode(', ', $keys),
        ));
    }
}
