<?php

namespace SocialLogin\Contracts;

use SocialLogin\Data\StateValue;

interface StateStore
{
    public function put(string $provider, StateValue $state): void;

    /** Reads and removes the state in one step, so a callback cannot be replayed. */
    public function pull(string $provider): ?StateValue;
}
