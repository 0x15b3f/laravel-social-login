<?php

namespace SocialLogin\Config;

final class Settings
{
    public function __construct(private readonly array $values)
    {
    }

    public function routes(): array
    {
        return array_merge([
            'enabled' => true,
            'prefix' => 'auth',
            'middleware' => ['web'],
            'after_login' => '/',
            'after_failure' => '/login',
        ], (array) ($this->values['routes'] ?? []));
    }

    public function api(): array
    {
        return array_merge([
            'enabled' => true,
            'prefix' => 'api/social',
            'middleware' => ['api'],
            'profile_by_token' => false,
        ], (array) ($this->values['api'] ?? []));
    }

    public function http(): array
    {
        return array_merge([
            'timeout' => 15,
            'connect_timeout' => 5,
            'retries' => 1,
            'user_agent' => 'laravel-social-login/1.0',
        ], (array) ($this->values['http'] ?? []));
    }

    public function security(): array
    {
        return array_merge([
            'state_ttl' => 600,
            'session_key' => 'social-login',
            'allow_http_redirect_uri' => false,
            'allowed_redirect_hosts' => [],
        ], (array) ($this->values['security'] ?? []));
    }

    public function profile(): array
    {
        return array_merge(['require' => ['email']], (array) ($this->values['profile'] ?? []));
    }

    public function identities(): array
    {
        return array_merge([
            'enabled' => false,
            'table' => 'social_identities',
            'store_tokens' => false,
            'users' => [
                'model' => 'App\\Models\\User',
                'create' => true,
                'link_by_email' => false,
                'fill' => ['name' => 'name', 'email' => 'email', 'avatar' => 'avatar_url'],
            ],
        ], (array) ($this->values['identities'] ?? []));
    }

    public function stateTtl(): int
    {
        return (int) $this->security()['state_ttl'];
    }

    public function requiredFields(): array
    {
        return array_values((array) $this->profile()['require']);
    }
}
