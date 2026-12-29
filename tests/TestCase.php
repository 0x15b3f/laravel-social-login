<?php

namespace SocialLogin\Tests;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\FileViewFinder;
use PHPUnit\Framework\TestCase as BaseTestCase;
use SocialLogin\Config\ProviderRepository;
use SocialLogin\Config\Settings;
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
use SocialLogin\Providers\ProviderFactory;
use SocialLogin\SocialLoginManager;
use SocialLogin\Tests\Support\ArrayStateStore;

/**
 * Builds the pieces the package touches without booting a Laravel app: a
 * container, an event dispatcher, a router and a config repository.
 */
abstract class TestCase extends BaseTestCase
{
    protected Container $app;
    protected Router $router;
    protected ProviderRepository $repository;
    protected ArrayStateStore $states;
    protected HttpFactory $http;

    protected function setUp(): void
    {
        putenv('SOCIAL_LOGIN_TEST_ID=test-client-id');
        putenv('SOCIAL_LOGIN_TEST_SECRET=test-client-secret');

        $this->app = new Container();
        $this->app->instance('config', new Repository([]));

        $dispatcher = new Dispatcher($this->app);
        $this->app->instance('events', $dispatcher);

        $this->http = new HttpFactory();
        $this->app->instance(HttpFactory::class, $this->http);

        $this->repository = $this->repository();
        $this->states = new ArrayStateStore();

        $this->bindPackage($dispatcher);

        $this->router = new Router($dispatcher, $this->app);
        $this->app->instance('router', $this->router);

        $url = new UrlGenerator($this->router->getRoutes(), Request::create('https://app.test'));
        $this->app->instance('url', $url);

        $this->app->instance('Illuminate\Contracts\Routing\ResponseFactory', new ResponseFactory(
            new ViewFactory(new EngineResolver(), new FileViewFinder(new Filesystem(), []), $dispatcher),
            new Redirector($url),
        ));

        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        Container::setInstance($this->app);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);
    }

    protected function repository(string $file = 'social-login.json'): ProviderRepository
    {
        return new ProviderRepository(
            path: __DIR__ . '/fixtures/' . $file,
            defaultsPath: __DIR__ . '/fixtures/providers',
        );
    }

    protected function manager(?ProviderRepository $repository = null): SocialLoginManager
    {
        return new SocialLoginManager(
            $repository ?? $this->repository,
            new ProviderFactory($this->app),
            $this->states,
            $this->app->make('events'),
            ($repository ?? $this->repository)->settings(),
            null,
        );
    }

    private function bindPackage(Dispatcher $dispatcher): void
    {
        $this->app->bind(AuthorizationUrlBuilder::class, HttpAuthorizationUrlBuilder::class);
        $this->app->bind(ClientSecretProvider::class, AppleClientSecret::class);
        $this->app->bind(ProfileFetcher::class, fn () => new HttpProfileFetcher($this->http));
        $this->app->bind(TokenExchanger::class, fn () => new HttpTokenExchanger($this->http, new AppleClientSecret()));
        $this->app->bind(ClaimsValidator::class, fn () => new IdTokenValidator(new JwksKeySet($this->http)));
        $this->app->bind(ProfileMapper::class, fn () => new DefaultProfileMapper(['email']));
        $this->app->instance(StateStore::class, $this->states);
        $this->app->instance(Settings::class, $this->repository->settings());
    }
}
