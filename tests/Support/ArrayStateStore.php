<?php

namespace SocialLogin\Tests\Support;

use SocialLogin\Contracts\StateStore;
use SocialLogin\Data\StateValue;

class ArrayStateStore implements StateStore
{
    /** @var array<string, StateValue> */
    public array $states = [];

    public function put(string $provider, StateValue $state): void
    {
        $this->states[$provider] = $state;
    }

    public function pull(string $provider): ?StateValue
    {
        $state = $this->states[$provider] ?? null;

        unset($this->states[$provider]);

        return $state;
    }
}
