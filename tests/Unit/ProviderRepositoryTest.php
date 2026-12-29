<?php

namespace SocialLogin\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SocialLogin\Config\ProviderRepository;
use SocialLogin\Exceptions\UnknownProviderException;

class ProviderRepositoryTest extends TestCase
{
    private function repository(): ProviderRepository
    {
        return new ProviderRepository(
            path: __DIR__ . '/../fixtures/social-login.json',
            defaultsPath: __DIR__ . '/../fixtures/providers',
        );
    }

    public function test_only_enabled_providers_are_returned(): void
    {
        $this->assertSame(['google', 'spotify', 'apple'], array_keys($this->repository()->enabled()));
    }

    public function test_the_app_file_overrides_the_default_but_keeps_the_rest(): void
    {
        $github = $this->repository()->get('github');

        $this->assertSame(['read:user'], $github->scopes());
        $this->assertSame('https://github.com/login/oauth/authorize', $github->endpoint('authorize_url'));
        $this->assertFalse($github->enabled());
    }

    public function test_a_provider_that_exists_only_in_the_app_file_works(): void
    {
        $spotify = $this->repository()->get('spotify');

        $this->assertTrue($spotify->enabled());
        $this->assertSame('https://accounts.spotify.com/authorize', $spotify->endpoint('authorize_url'));
    }

    public function test_env_placeholders_are_resolved_before_use(): void
    {
        putenv('SOCIAL_LOGIN_TEST_ID=spotify-client');

        $this->assertSame('spotify-client', $this->repository()->get('spotify')->clientId());
    }

    public function test_an_unknown_provider_says_what_is_known(): void
    {
        $this->expectException(UnknownProviderException::class);
        $this->expectExceptionMessageMatches('/google/');

        $this->repository()->get('linkedin');
    }

    public function test_a_fresh_install_without_the_file_is_not_an_error(): void
    {
        $repository = new ProviderRepository(path: '/nowhere/social-login.json', defaultsPath: __DIR__ . '/../fixtures/providers');

        $this->assertFalse($repository->exists());
    }

    public function test_reading_a_missing_file_says_where_it_looked(): void
    {
        $repository = new ProviderRepository(path: '/nowhere/social-login.json', defaultsPath: __DIR__ . '/../fixtures/providers');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/social-login.json/');

        $repository->enabled();
    }

    public function test_settings_fall_back_to_the_documented_defaults(): void
    {
        $settings = $this->repository()->settings();

        $this->assertTrue($settings->api()['enabled']);
        $this->assertSame('auth', $settings->routes()['prefix']);
        $this->assertSame(600, $settings->stateTtl());
        $this->assertSame(['email'], $settings->requiredFields());
    }
}
