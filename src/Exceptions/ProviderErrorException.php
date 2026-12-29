<?php

namespace SocialLogin\Exceptions;

class ProviderErrorException extends SocialLoginException
{
    public function __construct(
        public readonly string $provider,
        public readonly string $error,
        public readonly ?string $description = null,
        public readonly ?int $status = null,
    ) {
        parent::__construct(sprintf(
            '%s refused the request: %s%s',
            $provider,
            $error,
            $description ? ' (' . $description . ')' : '',
        ), $status ?? 0);
    }
}
