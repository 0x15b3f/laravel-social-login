<?php

namespace SocialLogin\Http;

use Illuminate\Contracts\Routing\Registrar;
use SocialLogin\Config\ProviderRepository;
use SocialLogin\Http\Controllers\ApiController;
use SocialLogin\Http\Controllers\WebCallbackController;
use SocialLogin\Http\Controllers\WebRedirectController;

/**
 * Registers routes for the enabled providers only, which is what makes a
 * disabled provider disappear from route:list and answer a plain 404.
 */
final class RouteRegistrar
{
    public function __construct(
        private readonly Registrar $router,
        private readonly ProviderRepository $repository,
    ) {
    }

    public function web(): void
    {
        $settings = $this->repository->settings()->routes();

        if (! $settings['enabled']) {
            return;
        }

        $prefix = trim((string) $settings['prefix'], '/');

        foreach ($this->repository->enabled() as $key => $config) {
            $this->router->middleware($settings['middleware'])
                ->prefix($prefix)
                ->get($key . '/redirect', [WebRedirectController::class, 'redirect'])
                ->defaults('provider', $key)
                ->name('social-login.' . $key . '.redirect');

            $methods = $config->responseMode() === 'form_post' ? ['GET', 'POST'] : ['GET'];

            $this->router->middleware($settings['middleware'])
                ->prefix($prefix)
                ->match($methods, $key . '/callback', [WebCallbackController::class, 'callback'])
                ->defaults('provider', $key)
                ->name('social-login.' . $key . '.callback');
        }
    }

    public function api(): void
    {
        $settings = $this->repository->settings()->api();

        if (! $settings['enabled']) {
            return;
        }

        $prefix = trim((string) $settings['prefix'], '/');

        $this->router->middleware($settings['middleware'])
            ->prefix($prefix)
            ->get('providers', [ApiController::class, 'providers'])
            ->name('social-login.api.providers');

        foreach ($this->repository->enabled() as $key => $config) {
            $this->router->middleware($settings['middleware'])->prefix($prefix)->group(function () use ($key, $settings) {
                $this->router->get($key . '/redirect', [ApiController::class, 'redirect'])->defaults('provider', $key)->name('social-login.api.' . $key . '.redirect');
                $this->router->post($key . '/callback', [ApiController::class, 'callback'])->defaults('provider', $key)->name('social-login.api.' . $key . '.callback');
                $this->router->post($key . '/token', [ApiController::class, 'token'])->defaults('provider', $key)->name('social-login.api.' . $key . '.token');
                $this->router->post($key . '/refresh', [ApiController::class, 'refresh'])->defaults('provider', $key)->name('social-login.api.' . $key . '.refresh');

                if ($settings['profile_by_token'] ?? false) {
                    $this->router->get($key . '/profile', [ApiController::class, 'profile'])->defaults('provider', $key)->name('social-login.api.' . $key . '.profile');
                }
            });
        }
    }
}
