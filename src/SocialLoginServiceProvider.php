<?php

namespace SocialLogin;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use SocialLogin\Config\ProviderRepository;
use SocialLogin\Config\Settings;
use SocialLogin\Console\CheckCommand;
use SocialLogin\Console\ProvidersCommand;
use SocialLogin\Contracts\AuthorizationUrlBuilder;
use SocialLogin\Contracts\ClaimsValidator;
use SocialLogin\Contracts\ClientSecretProvider;
use SocialLogin\Contracts\ProfileFetcher;
use SocialLogin\Contracts\ProfileMapper;
use SocialLogin\Contracts\StateStore;
use SocialLogin\Contracts\TokenExchanger;
use SocialLogin\Engine\AppleClientSecret;
use SocialLogin\Engine\DefaultProfileMapper;
use SocialLogin\Engine\HttpAuthorizationUrlBuilder;
use SocialLogin\Engine\HttpProfileFetcher;
use SocialLogin\Engine\HttpTokenExchanger;
use SocialLogin\Engine\IdTokenValidator;
use SocialLogin\Engine\JwksKeySet;
use SocialLogin\Engine\SessionStateStore;
use SocialLogin\Http\RouteRegistrar;
use SocialLogin\Identities\IdentityStore;
use SocialLogin\Providers\ProviderFactory;

class SocialLoginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/social-login.php', 'social-login');

        $this->app->singleton(ProviderRepository::class, fn ($app) => new ProviderRepository(
            path: (string) $app['config']->get('social-login.path'),
            defaultsPath: __DIR__ . '/../resources/providers',
            cache: $app->bound('cache') ? $app->make(Cache::class) : null,
            useCache: (bool) $app['config']->get('social-login.cache', true),
        ));

        $this->app->bind(Settings::class, fn ($app) => $app->make(ProviderRepository::class)->settings());

        $this->app->bind(AuthorizationUrlBuilder::class, HttpAuthorizationUrlBuilder::class);
        $this->app->bind(ProfileFetcher::class, fn ($app) => new HttpProfileFetcher($app->make(Factory::class)));
        $this->app->bind(ClientSecretProvider::class, AppleClientSecret::class);

        $this->app->bind(TokenExchanger::class, fn ($app) => new HttpTokenExchanger(
            $app->make(Factory::class),
            $app->make(ClientSecretProvider::class),
        ));

        $this->app->bind(ClaimsValidator::class, fn ($app) => new IdTokenValidator(
            new JwksKeySet($app->make(Factory::class), $app->bound('cache') ? $app->make(Cache::class) : null),
        ));

        $this->app->bind(ProfileMapper::class, fn ($app) => new DefaultProfileMapper(
            $app->make(Settings::class)->requiredFields(),
        ));

        $this->app->bind(StateStore::class, fn ($app) => new SessionStateStore(
            $app->make(Session::class),
            (string) $app->make(Settings::class)->security()['session_key'],
        ));

        $this->app->singleton(SocialLoginManager::class, function ($app) {
            $settings = $app->make(Settings::class);

            return new SocialLoginManager(
                $app->make(ProviderRepository::class),
                new ProviderFactory($app),
                $app->make(StateStore::class),
                $app['events'],
                $settings,
                new IdentityStore($settings),
            );
        });

        $this->app->alias(SocialLoginManager::class, 'social-login');
    }

    public function boot(): void
    {
        $repository = $this->app->make(ProviderRepository::class);

        if ($repository->exists()) {
            $registrar = new RouteRegistrar($this->app['router'], $repository);
            $registrar->web();
            $registrar->api();
        }

        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'social-login');

        Blade::component('social-login::components.buttons', 'social-login-buttons');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../stubs/social-login.json' => config_path('social-login.json'),
            ], 'social-login-config');

            $this->publishes([
                __DIR__ . '/../database/migrations/create_social_identities_table.php.stub' => database_path('migrations/' . date('Y_m_d_His') . '_create_social_identities_table.php'),
            ], 'social-login-migrations');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/social-login'),
            ], 'social-login-views');

            $this->commands([CheckCommand::class, ProvidersCommand::class]);
        }
    }
}
