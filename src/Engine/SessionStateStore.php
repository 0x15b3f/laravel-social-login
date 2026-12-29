<?php

namespace SocialLogin\Engine;

use Illuminate\Contracts\Session\Session;
use SocialLogin\Contracts\StateStore;
use SocialLogin\Data\StateValue;

final class SessionStateStore implements StateStore
{
    public function __construct(
        private readonly Session $session,
        private readonly string $key = 'social-login',
    ) {
    }

    public function put(string $provider, StateValue $state): void
    {
        $values = (array) $this->session->get($this->key, []);
        $values[$provider] = $state->toArray();

        $this->session->put($this->key, $values);
    }

    public function pull(string $provider): ?StateValue
    {
        $values = (array) $this->session->get($this->key, []);
        $state = $values[$provider] ?? null;

        if ($state === null) {
            return null;
        }

        unset($values[$provider]);
        $this->session->put($this->key, $values);

        return StateValue::fromArray((array) $state);
    }
}
