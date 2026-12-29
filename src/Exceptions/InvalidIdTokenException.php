<?php

namespace SocialLogin\Exceptions;

class InvalidIdTokenException extends SocialLoginException
{
    public static function because(string $reason): self
    {
        return new self('The id_token was rejected: ' . $reason . '.');
    }
}
