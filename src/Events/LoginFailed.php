<?php

namespace SocialLogin\Events;

use Throwable;

final class LoginFailed
{
    public function __construct(
        public readonly string $provider,
        public readonly Throwable $exception,
    ) {
    }
}
