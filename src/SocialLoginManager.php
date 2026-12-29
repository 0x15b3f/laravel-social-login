<?php

namespace SocialLogin;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use SocialLogin\Config\ProviderRepository;
use SocialLogin\Config\Settings;
use SocialLogin\Contracts\Provider;
use SocialLogin\Contracts\StateStore;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Data\SocialProfile;
use SocialLogin\Data\SocialResult;
use SocialLogin\Data\SocialTokens;
use SocialLogin\Data\StateValue;
use SocialLogin\Engine\Pkce;
use SocialLogin\Events\LoginFailed;
use SocialLogin\Events\LoginSucceeded;
use SocialLogin\Exceptions\InvalidStateException;
use SocialLogin\Exceptions\ProviderDisabledException;
use SocialLogin\Identities\IdentityStore;
use SocialLogin\Providers\ProviderFactory;

final class SocialLoginManager
{
    public function __construct(
        private readonly ProviderRepository $repository,
        private readonly ProviderFactory $factory,
        private readonly StateStore $states,
        private readonly Dispatcher $events,
        private readonly Settings $settings,
        private readonly ?IdentityStore $identities = null,
    ) {
    }

    /** @return array<int, string> */
    public function providers(): array
    {
        return array_keys($this->repository->enabled());
    }

    public function has(string $provider): bool
    {
        return $this->repository->find($provider)?->enabled() === true;
    }

    public function provider(string $provider): Provider
    {
        $config = $this->repository->get($provider);

        if (! $config->enabled()) {
            throw ProviderDisabledException::for($provider);
        }

        return $this->factory->make($config);
    }

    /** @return array<int, array<string, mixed>> */
    public function buttons(): array
    {
        $buttons = [];

        foreach ($this->repository->enabled() as $key => $config) {
            if ($config->button() === false) {
                continue;
            }

            $buttons[] = array_merge([
                'provider' => $key,
                'label' => $config->label(),
                'url' => route('social-login.' . $key . '.redirect'),
            ], $config->button() ?? []);
        }

        return $buttons;
    }

    public function redirectUrl(string $provider, ?string $intended = null): string
    {
        $config = $this->repository->get($provider);

        if (! $config->enabled()) {
            throw ProviderDisabledException::for($provider);
        }

        $verifier = $config->usesPkce() ? Pkce::generate() : null;
        $state = bin2hex(random_bytes(20));

        $this->states->put($provider, new StateValue(
            state: $state,
            verifier: $verifier?->verifier,
            nonce: $config->endpoint('jwks_uri') !== null ? bin2hex(random_bytes(16)) : null,
            intended: $intended,
            expiresAt: time() + $this->settings->stateTtl(),
        ));

        return $this->factory->make($config)->authorizeUrl($state, $verifier?->verifier);
    }

    public function callback(string $provider, Request $request): SocialResult
    {
        try {
            return $this->complete($provider, $request);
        } catch (\Throwable $e) {
            $this->events->dispatch(new LoginFailed($provider, $e));

            throw $e;
        }
    }

    public function profile(string $provider, Request $request): SocialProfile
    {
        return $this->callback($provider, $request)->profile;
    }

    public function refresh(string $provider, string $refreshToken): SocialTokens
    {
        return $this->provider($provider)->refresh($refreshToken);
    }

    public function loginOrRegister(string $provider, Request $request): SocialResult
    {
        $result = $this->callback($provider, $request);

        if ($this->identities === null) {
            return $result;
        }

        return $this->identities->link($result);
    }

    public function settings(): Settings
    {
        return $this->settings;
    }

    public function repository(): ProviderRepository
    {
        return $this->repository;
    }

    private function complete(string $provider, Request $request): SocialResult
    {
        $config = $this->repository->get($provider);

        if (! $config->enabled()) {
            throw ProviderDisabledException::for($provider);
        }

        $state = $this->pullState($provider, (string) $request->query('state', $request->input('state', '')));

        if ($request->query('error') !== null || $request->input('error') !== null) {
            throw new \SocialLogin\Exceptions\ProviderErrorException(
                $provider,
                (string) $request->input('error'),
                $request->input('error_description'),
            );
        }

        $code = (string) $request->input('code', '');

        if ($code === '') {
            throw InvalidStateException::for($provider, 'the callback carried no code');
        }

        $driver = $this->factory->make($config);
        $tokens = $driver->exchange($code, $state->verifier, $config->redirectUri());
        $profile = $driver->profile($tokens, $this->callbackExtras($request, $state));

        $this->events->dispatch(new LoginSucceeded($provider, $profile, $tokens));

        return new SocialResult($profile, $tokens, $state);
    }

    private function pullState(string $provider, string $received): StateValue
    {
        $state = $this->states->pull($provider);

        if ($state === null) {
            throw InvalidStateException::for($provider, 'no state was stored for this session');
        }

        if ($state->isExpired()) {
            throw InvalidStateException::for($provider, 'it expired');
        }

        if (! hash_equals($state->state, $received)) {
            throw InvalidStateException::for($provider, 'the state does not match');
        }

        return $state;
    }

    /** @return array<string, mixed> */
    private function callbackExtras(Request $request, StateValue $state): array
    {
        return array_filter([
            'nonce' => $state->nonce,
            'user' => $request->input('user'),
            'intended' => $state->intended,
        ], fn ($value) => $value !== null);
    }
}
