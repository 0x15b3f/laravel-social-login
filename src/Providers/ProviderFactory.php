<?php

namespace SocialLogin\Providers;

use Illuminate\Contracts\Container\Container;
use SocialLogin\Contracts\AuthorizationUrlBuilder;
use SocialLogin\Contracts\ClaimsValidator;
use SocialLogin\Contracts\ProfileFetcher;
use SocialLogin\Contracts\ProfileMapper;
use SocialLogin\Contracts\Provider;
use SocialLogin\Contracts\TokenExchanger;
use SocialLogin\Data\ProviderConfig;
use SocialLogin\Engine\GenericProvider;

final class ProviderFactory
{
    public function __construct(private readonly Container $container)
    {
    }

    public function make(ProviderConfig $config): Provider
    {
        $driver = $config->driver();

        if ($driver !== null) {
            return $this->container->make($driver, ['config' => $config]);
        }

        return new GenericProvider(
            $config,
            $this->container->make(AuthorizationUrlBuilder::class),
            $this->container->make(TokenExchanger::class),
            $this->container->make(ProfileFetcher::class),
            $this->container->make(ClaimsValidator::class),
            $this->container->make(ProfileMapper::class),
        );
    }
}
